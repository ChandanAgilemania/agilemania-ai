<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\GeneratedCv;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;

class CvGenerationService
{
    public function __construct(
        private PromptBuilderService $promptBuilder,
        private RecommendationResolverService $recommendationResolver,
        private IntelligenceLoaderService $intelligenceLoader,
        private CacheService $cacheService,
    ) {}

    /**
     * Generate a premium CV for the given evaluation.
     */
    public function generate(Evaluation $evaluation, GeneratedCv $generatedCv): void
    {
        $evaluation->load(['focusArea', 'cvDocument', 'linkedinSnapshot', 'user']);

        $user = $evaluation->user;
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

        // 4. Resolve recommendations
        $gaps = $this->extractGapsForRecommendations($evaluationJson);
        $recommendations = $this->recommendationResolver->resolve($focusAreaCode, $gaps);

        // 5. Build focus area skills string
        $focusAreaSkills = $this->buildFocusAreaSkills($evaluation->focus_area_id);

        Log::info('CV Generation: Building prompt', [
            'evaluation_id' => $evaluation->id,
            'focus_area' => $focusAreaCode,
            'target_role' => $targetRole,
            'recommendations_count' => count($recommendations),
        ]);

        // 6. Build the prompt
        $prompt = $this->promptBuilder->buildCvGenerationPrompt(
            $focusAreaCode,
            $targetRole,
            $cvText,
            $linkedinText,
            $evaluationJson,
            $recommendations,
            $focusAreaSkills
        );

        // 7. Call OpenAI
        $result = $this->callOpenAi(
            $prompt['system'],
            $prompt['user'],
            $prompt['temperature'],
            16384,
            'CV Generation Engine',
            $prompt['model_name']
        );

        // 8. Validate response
        if (empty($result['final_cv_text'])) {
            throw new \RuntimeException('CV Generation: AI response missing final_cv_text field.');
        }

        // 9. Update GeneratedCv record
        $generatedCv->update([
            'content_json' => $result,
            'final_cv_text' => $result['final_cv_text'],
            'prompt_version' => $prompt['version'],
            'model_name' => $prompt['model_name'],
        ]);

        Log::info('CV Generation: Completed', [
            'evaluation_id' => $evaluation->id,
            'generated_cv_id' => $generatedCv->id,
        ]);
    }

    /**
     * Get the evaluation JSON (Prompt A output) from analysis cache or evaluation dimensions.
     */
    private function getEvaluationJson(Evaluation $evaluation): array
    {
        // Try to get from analysis cache first (stores the full Prompt A output)
        $user = $evaluation->user;
        $cvSha = $evaluation->cv_sha256 ?? '';
        $linkedinSha = $evaluation->linkedin_sha256 ?? '';

        // Build input hash to look up cache
        $cvText = $evaluation->cvDocument?->text_extracted ?? '';
        $focusAreaCode = $evaluation->focusArea->code ?? '';
        $targetRole = $evaluation->target_role ?? '';
        $targetCountry = $evaluation->target_country ?? '';

        $inputHash = $this->cacheService->computeInputHash(
            $cvText,
            $linkedinSha,
            $focusAreaCode,
            $targetRole,
            $targetCountry
        );

        $cached = $this->cacheService->get($user->id, $inputHash);

        if ($cached && $cached->skill_gap_report) {
            return $cached->skill_gap_report;
        }

        // Fallback: build a minimal evaluation JSON from the evaluation record
        Log::warning('CV Generation: No cached evaluation JSON found, building from evaluation dimensions', [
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
     * Extract gap info for recommendation resolution.
     */
    private function extractGapsForRecommendations(array $evaluationJson): array
    {
        $gaps = [];

        foreach ($evaluationJson['gaps'] ?? [] as $gap) {
            $gaps[] = [
                'dimension_code' => $gap['dimension_code'] ?? null,
                'gap_type' => $gap['gap_type'] ?? 'Missing',
            ];
        }

        foreach ($evaluationJson['dimension_scores'] ?? [] as $dimScore) {
            $score = $dimScore['score_0_5'] ?? 0;
            if ($score < 3) {
                $dimensionCode = $dimScore['dimension_code'] ?? null;
                $alreadyAdded = collect($gaps)->contains('dimension_code', $dimensionCode);
                if (!$alreadyAdded && $dimensionCode) {
                    $gaps[] = [
                        'dimension_code' => $dimensionCode,
                        'gap_type' => $score > 0 ? 'Weak evidence' : 'Missing',
                    ];
                }
            }
        }

        return $gaps;
    }

    /**
     * Build a comma-separated string of focus area skills for the prompt.
     */
    private function buildFocusAreaSkills(?int $focusAreaId): string
    {
        if (!$focusAreaId) {
            return '(No focus area skills available)';
        }

        $matrix = $this->intelligenceLoader->getDimensionMatrix($focusAreaId);

        $skills = $matrix->pluck('ats_skills_area')
            ->filter()
            ->flatMap(fn (string $skillsArea) => array_map('trim', explode(',', $skillsArea)))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (empty($skills)) {
            return '(No focus area skills available)';
        }

        return implode(', ', $skills);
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
}
