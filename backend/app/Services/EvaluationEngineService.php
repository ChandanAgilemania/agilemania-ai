<?php

namespace App\Services;

use App\DTOs\EvaluationContext;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\EvaluationDimension;
use App\Models\FocusArea;
use App\Models\LinkedinSnapshot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;

class EvaluationEngineService
{
    public function __construct(
        private OpenAiParserService $parserService,
        private IntelligenceLoaderService $intelligenceLoader,
        private PromptBuilderService $promptBuilder,
        private PromptService $promptService,
        private CacheService $cacheService,
        private EvaluationContextBuilder $contextBuilder,
    ) {}

    /**
     * Run the full evaluation pipeline for a user.
     *
     * Steps 0-3: Build context → Cache check → Call Prompt A → Validate → Persist
     *
     * @return array{evaluation: Evaluation, evaluation_json: array, from_cache: bool, context: ?EvaluationContext}
     */
    public function evaluate(User $user): array
    {
        // --- Steps 0-2: Build context (CV, LinkedIn, intelligence, cache hash) ---
        $ctx = $this->contextBuilder->build($user);

        // --- Cache check ---
        $cached = $this->cacheService->get($user->id, $ctx->inputHash);

        if ($cached && $cached->skill_gap_report) {
            $existingEvaluation = Evaluation::where('user_id', $user->id)
                ->where('status', Evaluation::STATUS_COMPLETED)
                ->latest()
                ->first();

            if ($existingEvaluation) {
                return [
                    'evaluation' => $existingEvaluation,
                    'evaluation_json' => $cached->skill_gap_report,
                    'from_cache' => true,
                    'context' => $ctx,
                ];
            }
        }

        $intelligence = $ctx->toIntelligenceArray();

        // Create a placeholder evaluation with status=running
        $evaluation = Evaluation::create([
            'user_id' => $user->id,
            'status' => Evaluation::STATUS_RUNNING,
            'started_at' => now(),
            'focus_area_id' => $ctx->focusArea->id,
            'target_role' => $ctx->targetRole,
            'target_country' => $ctx->targetCountry,
            'cv_document_id' => $ctx->cvDocument?->id,
            'cv_sha256' => $ctx->cvDocument?->sha256 ?? hash('sha256', ''),
            'linkedin_snapshot_id' => $ctx->linkedinSnapshot->id,
            'linkedin_sha256' => $ctx->linkedinSnapshot->sha256,
            'jd_cluster_id' => $ctx->jdCluster?->id,
        ]);

        try {
            // --- Step 3: Call Prompt A (Evaluation Engine) ---
            $prompt = $this->promptBuilder->buildEvaluationPrompt(
                $ctx->cvText,
                $ctx->linkedinText,
                $intelligence,
                $ctx->focusAreaCode,
                $ctx->targetRole,
                $ctx->targetCountry
            );

            $evaluationJson = $this->callOpenAi(
                $prompt['system'],
                $prompt['user'],
                $prompt['temperature'],
                16384,
                'Evaluation Prompt A',
                $prompt['model_name']
            );

            // Validate the response has required structure and dimension count
            $this->validateEvaluationJson($evaluationJson, $intelligence, $user);

            // --- Update evaluation with scores and persist dimensions ---
            $this->completeEvaluation(
                $evaluation,
                $ctx,
                $intelligence,
                $evaluationJson
            );

            Log::info('Evaluation completed', [
                'user_id' => $user->id,
                'evaluation_id' => $evaluation->id,
                'rri' => $evaluation->rri,
            ]);

            return [
                'evaluation' => $evaluation,
                'evaluation_json' => $evaluationJson,
                'from_cache' => false,
                'context' => $ctx,
            ];
        } catch (\Exception $e) {
            $evaluation->update([
                'status' => Evaluation::STATUS_FAILED,
                'completed_at' => now(),
            ]);
            throw $e;
        }
    }

    /**
     * Build the evaluation context only (for cache checking without running evaluation).
     */
    public function buildContextOnly(User $user): EvaluationContext
    {
        return $this->contextBuilder->build($user);
    }

    /**
     * Run evaluation pipeline using a pre-created Evaluation record.
     * Used by the queue job where the record is created before dispatch.
     *
     * @return array{evaluation: Evaluation, evaluation_json: array, from_cache: bool, context: EvaluationContext}
     */
    public function evaluateWithExistingRecord(User $user, Evaluation $evaluation, EvaluationContext $ctx): array
    {
        $intelligence = $ctx->toIntelligenceArray();

        try {
            // Call Prompt A (Evaluation Engine)
            $prompt = $this->promptBuilder->buildEvaluationPrompt(
                $ctx->cvText,
                $ctx->linkedinText,
                $intelligence,
                $ctx->focusAreaCode,
                $ctx->targetRole,
                $ctx->targetCountry
            );

            $evaluationJson = $this->callOpenAi(
                $prompt['system'],
                $prompt['user'],
                $prompt['temperature'],
                16384,
                'Evaluation Prompt A',
                $prompt['model_name']
            );

            // Validate the response has required structure and dimension count
            $this->validateEvaluationJson($evaluationJson, $intelligence, $user);

            // Update evaluation with scores and persist dimensions
            $this->completeEvaluation($evaluation, $ctx, $intelligence, $evaluationJson);

            Log::info('Evaluation completed (async)', [
                'user_id' => $user->id,
                'evaluation_id' => $evaluation->id,
                'rri' => $evaluation->rri,
            ]);

            return [
                'evaluation' => $evaluation,
                'evaluation_json' => $evaluationJson,
                'from_cache' => false,
                'context' => $ctx,
            ];
        } catch (\Exception $e) {
            $evaluation->update([
                'status' => Evaluation::STATUS_FAILED,
                'completed_at' => now(),
            ]);
            throw $e;
        }
    }

    /**
     * Get the most recent completed evaluation for a user.
     */
    public function getExistingEvaluation(User $user): ?Evaluation
    {
        return Evaluation::where('user_id', $user->id)
            ->where('status', Evaluation::STATUS_COMPLETED)
            ->with(['evaluationDimensions.dimension', 'reports', 'cvVariants'])
            ->latest()
            ->first();
    }

    /**
     * Build a text representation of the LinkedIn snapshot for the prompt.
     */
    public static function buildLinkedinText(LinkedinSnapshot $snapshot): string
    {
        $parts = [];

        if ($snapshot->headline) {
            $parts[] = "Headline: {$snapshot->headline}";
        }
        if ($snapshot->about) {
            $parts[] = "About: {$snapshot->about}";
        }
        if ($snapshot->experience) {
            $parts[] = "Experience: {$snapshot->experience}";
        }
        if ($snapshot->skills) {
            $parts[] = "Skills: {$snapshot->skills}";
        }

        if (empty($parts) || (!$snapshot->about && !$snapshot->experience && !$snapshot->skills)) {
            $parts[] = '(LinkedIn profile details not available. Use CV content to infer what is likely missing from LinkedIn.)';
        }

        return implode("\n", $parts);
    }

    /**
     * Call OpenAI with retry on invalid JSON.
     */
    private function callOpenAi(
        string $systemPrompt,
        string $userPrompt,
        float $temperature,
        int $maxTokens,
        string $context,
        string $modelName = 'gpt-4o'
    ): array {
        $attempts = 0;
        $maxAttempts = 2;

        while ($attempts < $maxAttempts) {
            $attempts++;

            try {
                $response = OpenAI::chat()->create([
                    'model' => $modelName,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'response_format' => ['type' => 'json_object'],
                    'temperature' => $temperature,
                    'max_tokens' => $maxTokens,
                ]);

                $content = $response->choices[0]->message->content;
                $finishReason = $response->choices[0]->finishReason ?? 'unknown';
                $parsed = json_decode($content, true);

                if ($finishReason !== 'stop') {
                    Log::warning("{$context}: finish_reason={$finishReason} on attempt {$attempts}", [
                        'model' => $modelName,
                        'max_tokens' => $maxTokens,
                    ]);
                }

                if (!is_array($parsed)) {
                    Log::warning("{$context}: Non-JSON response on attempt {$attempts}", [
                        'content' => substr($content, 0, 500),
                        'finish_reason' => $finishReason,
                    ]);

                    if ($attempts >= $maxAttempts) {
                        throw new \RuntimeException("{$context}: Invalid JSON response after {$maxAttempts} attempts.");
                    }
                    continue;
                }

                Log::info("{$context}: OpenAI call successful", [
                    'attempt' => $attempts,
                    'model' => $modelName,
                    'tokens_used' => $response->usage->totalTokens ?? null,
                    'finish_reason' => $finishReason,
                ]);

                return $parsed;
            } catch (\Exception $e) {
                if ($attempts >= $maxAttempts) {
                    Log::error("{$context}: OpenAI call failed", [
                        'error' => $e->getMessage(),
                    ]);
                    throw $e;
                }

                Log::warning("{$context}: Retrying after error", [
                    'attempt' => $attempts,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        throw new \RuntimeException("{$context}: Failed after {$maxAttempts} attempts.");
    }

    /**
     * Validate that the evaluation JSON has the expected structure and dimension count.
     */
    private function validateEvaluationJson(array $json, array $intelligence, User $user): void
    {
        $required = ['dimension_scores', 'scores', 'strengths', 'gaps'];

        foreach ($required as $key) {
            if (!isset($json[$key])) {
                throw new \RuntimeException("Evaluation JSON missing required key: {$key}");
            }
        }

        if (!isset($json['scores']['role_readiness_index_0_100'])) {
            throw new \RuntimeException('Evaluation JSON missing scores.role_readiness_index_0_100');
        }

        // Validate dimension count matches expected
        $expectedCount = $intelligence['dimension_matrix']->count();
        $returnedScores = $json['dimension_scores'] ?? [];
        $returnedCount = count($returnedScores);

        if ($returnedCount < $expectedCount) {
            $expectedCodes = $intelligence['dimension_matrix']->pluck('dimension_code')->toArray();
            $returnedCodes = array_column($returnedScores, 'dimension_code');
            $missingCodes = array_values(array_diff($expectedCodes, $returnedCodes));

            $focusAreaCode = $intelligence['focus_area']->code ?? 'UNKNOWN';

            Log::error('Dimension count mismatch in evaluation response', [
                'user_id' => $user->id,
                'focus_area_code' => $focusAreaCode,
                'expected' => $expectedCount,
                'returned' => $returnedCount,
                'missing_codes' => $missingCodes,
            ]);

            // Log to failed_evaluation_logs table for tracking
            DB::table('failed_evaluation_logs')->insert([
                'user_id' => $user->id,
                'focus_area_code' => $focusAreaCode,
                'expected_dimension_count' => $expectedCount,
                'returned_dimension_count' => $returnedCount,
                'missing_dimension_codes' => json_encode($missingCodes),
                'raw_response_excerpt' => substr(json_encode($json), 0, 5000),
                'error_type' => 'DIMENSION_MISMATCH',
                'created_at' => now(),
            ]);

            throw new \RuntimeException(
                "AI returned {$returnedCount} dimensions, expected {$expectedCount}. "
                . 'Missing: ' . implode(', ', $missingCodes)
            );
        }
    }

    /**
     * Complete the evaluation: update the running row with scores and persist dimension records.
     */
    private function completeEvaluation(
        Evaluation $evaluation,
        EvaluationContext $ctx,
        array $intelligence,
        array $evaluationJson
    ): void {
        DB::transaction(function () use ($evaluation, $ctx, $intelligence, $evaluationJson) {
            $scores = $evaluationJson['scores'] ?? [];
            $candidateProfile = $evaluationJson['candidate_profile'] ?? [];
            $jdCluster = $intelligence['jd_cluster'];

            $evaluation->update([
                'status' => Evaluation::STATUS_COMPLETED,
                'completed_at' => now(),
                'jd_cluster_id' => $jdCluster?->id,
                'cv_document_id' => $ctx->cvDocument?->id,
                'cv_sha256' => $ctx->cvDocument?->sha256 ?? hash('sha256', ''),
                'linkedin_snapshot_id' => $ctx->linkedinSnapshot->id,
                'linkedin_sha256' => $ctx->linkedinSnapshot->sha256,
                'rri' => $scores['role_readiness_index_0_100'] ?? 0,
                'rri_adjusted' => $scores['role_readiness_index_0_100'] ?? 0,
                'ats_score' => $scores['ats_alignment_0_100'] ?? 0,
                'evidence_score' => 0,
                'framework_score' => 0,
                'ai_index' => $scores['ai_fluency_score_0_100'] ?? 0,
                'market_fit' => $scores['capability_alignment_0_100'] ?? 0,
                'confidence' => 'MEDIUM',
                'candidate_fact_pack' => $candidateProfile,
                'market_benchmark' => null,
                'risk_flags' => $evaluationJson['risk'] ?? null,
            ]);

            // Persist dimension scores
            $dimensionScores = $evaluationJson['dimension_scores'] ?? [];
            foreach ($dimensionScores as $dimScore) {
                $dimensionCode = $dimScore['dimension_code'] ?? null;

                if (!$dimensionCode) {
                    continue;
                }

                $dimension = \App\Models\Dimension::where('code', $dimensionCode)->first();

                if (!$dimension) {
                    Log::warning('Dimension not found for score', ['code' => $dimensionCode]);
                    continue;
                }

                // Map evidence_level to numeric
                $evidenceMap = ['L0' => 0, 'L1' => 1, 'L2' => 2, 'L3' => 3, 'L4' => 4];
                $evidenceLevel = $dimScore['evidence_level'] ?? 'L0';
                $evidenceNum = $evidenceMap[$evidenceLevel] ?? 0;

                // Map value_signal
                $valueSignalMap = [
                    'Strong' => 'HIGH',
                    'Medium' => 'MEDIUM',
                    'Weak' => 'LOW',
                    'Missing' => 'LOW',
                ];

                $frameworkSignal = $dimScore['framework_signal'] ?? 'Missing';
                $fwListed = in_array($frameworkSignal, ['Applied', 'MentionedOnly']) ? 1 : 0;
                $fwApplied = $frameworkSignal === 'Applied' ? 1 : 0;

                EvaluationDimension::create([
                    'evaluation_id' => $evaluation->id,
                    'dimension_id' => $dimension->id,
                    'ats_match_cv' => $dimScore['detect_presence'] ?? 0,
                    'ats_match_li' => 0,
                    'evidence_cv' => $evidenceNum,
                    'evidence_li' => 0,
                    'fw_listed' => $fwListed,
                    'fw_applied' => $fwApplied,
                    'value_signal' => $valueSignalMap[$dimScore['value_signal'] ?? 'Missing'] ?? 'MEDIUM',
                    'jd_weight' => $dimScore['weights']['jd_weight'] ?? 3,
                    'required_level' => 'L3',
                    'must_have' => false,
                    'final_dimension_score' => $dimScore['score_0_5'] ?? 0,
                    'gap_type' => $dimScore['score_0_5'] < 3 ? ($dimScore['detect_presence'] ? 'Weak evidence' : 'Missing') : null,
                    'rec_short' => null,
                    'rec_near' => null,
                    'rec_long' => null,
                ]);
            }
        });
    }
}
