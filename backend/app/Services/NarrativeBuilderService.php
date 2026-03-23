<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\NarrativeBuild;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;

class NarrativeBuilderService
{
    public function __construct(
        private PromptBuilderService $promptBuilder,
        private CacheService $cacheService,
    ) {}

    /**
     * Generate a career narrative for the given evaluation.
     */
    public function generate(Evaluation $evaluation, NarrativeBuild $build): void
    {
        $evaluation->load(['focusArea', 'cvDocument', 'linkedinSnapshot', 'user']);

        $focusAreaCode = $evaluation->focusArea->code ?? '';
        $targetRole = $evaluation->target_role ?? '';

        // 1. Get CV text
        $cvText = $evaluation->cvDocument?->text_extracted ?? '';

        // 2. Build LinkedIn text
        $linkedinText = $evaluation->linkedinSnapshot
            ? EvaluationEngineService::buildLinkedinText($evaluation->linkedinSnapshot)
            : '(LinkedIn profile not available)';

        // 3. Get evaluation JSON from analysis cache
        $evaluationJson = $this->getEvaluationJson($evaluation);

        Log::info('Narrative Builder: Building prompt', [
            'evaluation_id' => $evaluation->id,
            'focus_area' => $focusAreaCode,
            'target_role' => $targetRole,
        ]);

        // 4. Build the prompt (optional user inputs default to empty)
        $prompt = $this->promptBuilder->buildNarrativePrompt(
            $focusAreaCode,
            $targetRole,
            $cvText,
            $linkedinText,
            $evaluationJson
        );

        // 5. Call OpenAI
        $result = $this->callOpenAi(
            $prompt['system'],
            $prompt['user'],
            $prompt['temperature'],
            16384,
            'Career Narrative Builder',
            $prompt['model_name']
        );

        // 6. Validate response
        if (empty($result['market_position']) || empty($result['career_identity'])) {
            throw new \RuntimeException('Narrative Builder: AI response missing required fields (market_position, career_identity).');
        }

        // 7. Update NarrativeBuild record
        $build->update([
            'narrative_json' => $result,
            'prompt_version' => $prompt['version'],
            'model_name' => $prompt['model_name'],
        ]);

        Log::info('Narrative Builder: Completed', [
            'evaluation_id' => $evaluation->id,
            'narrative_build_id' => $build->id,
        ]);
    }

    /**
     * Get the evaluation JSON from analysis cache or evaluation dimensions.
     */
    private function getEvaluationJson(Evaluation $evaluation): array
    {
        $user = $evaluation->user;
        $cvText = $evaluation->cvDocument?->text_extracted ?? '';
        $linkedinSha = $evaluation->linkedin_sha256 ?? '';
        $focusAreaCode = $evaluation->focusArea->code ?? '';
        $targetRole = $evaluation->target_role ?? '';
        $targetCountry = $evaluation->target_country ?? '';

        $inputHash = $this->cacheService->computeInputHash(
            $cvText, $linkedinSha, $focusAreaCode, $targetRole, $targetCountry
        );

        $cached = $this->cacheService->get($user->id, $inputHash);

        if ($cached && $cached->skill_gap_report) {
            return $cached->skill_gap_report;
        }

        // Fallback: build minimal evaluation JSON from dimensions
        Log::warning('Narrative Builder: No cached evaluation JSON, building from dimensions', [
            'evaluation_id' => $evaluation->id,
        ]);

        $evaluation->load('evaluationDimensions.dimension');

        $dimensionScores = [];
        $gaps = [];

        foreach ($evaluation->evaluationDimensions as $ed) {
            $dimensionScores[] = [
                'dimension_code' => $ed->dimension->code ?? '',
                'dimension_name' => $ed->dimension->name ?? '',
                'score_0_5' => $ed->score_0_5 ?? 0,
                'evidence_level' => $ed->evidence_level ?? 'L0',
            ];

            if (($ed->score_0_5 ?? 0) < 3) {
                $gaps[] = [
                    'dimension_code' => $ed->dimension->code ?? '',
                    'gap_type' => $ed->score_0_5 > 0 ? 'Weak evidence' : 'Missing',
                ];
            }
        }

        return [
            'dimension_scores' => $dimensionScores,
            'gaps' => $gaps,
            'rri' => (float) $evaluation->rri,
            'ats_score' => (float) $evaluation->ats_score,
        ];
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
                    Log::warning("{$context}: finish_reason={$finishReason} on attempt {$attempts}");
                }

                if (!is_array($parsed)) {
                    if ($attempts >= $maxAttempts) {
                        throw new \RuntimeException("{$context}: Invalid JSON response after {$maxAttempts} attempts.");
                    }
                    continue;
                }

                Log::info("{$context}: OpenAI call successful", [
                    'attempt' => $attempts,
                    'model' => $modelName,
                    'tokens_used' => $response->usage->totalTokens ?? null,
                ]);

                return $parsed;
            } catch (\Exception $e) {
                if ($attempts >= $maxAttempts) {
                    Log::error("{$context}: OpenAI call failed", ['error' => $e->getMessage()]);
                    throw $e;
                }
                Log::warning("{$context}: Retrying after error", ['error' => $e->getMessage()]);
            }
        }

        throw new \RuntimeException("{$context}: Failed after {$maxAttempts} attempts.");
    }
}
