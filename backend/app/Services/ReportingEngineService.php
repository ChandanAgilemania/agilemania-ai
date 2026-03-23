<?php

namespace App\Services;

use App\DTOs\EvaluationContext;
use App\Models\CvVariant;
use App\Models\Evaluation;
use App\Models\Report;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;

class ReportingEngineService
{
    private ?string $modelName = null;

    public function __construct(
        private RecommendationResolverService $recommendationResolver,
        private PromptBuilderService $promptBuilder,
        private CacheService $cacheService,
    ) {}

    /**
     * Generate reports from an evaluation.
     *
     * Steps 4-6: Resolve recommendations → Call Prompt B → Persist → Cache
     *
     * @return array{report: Report, report_json: array}
     */
    public function generateReport(Evaluation $evaluation, array $evaluationJson, ?EvaluationContext $ctx = null): array
    {
        $focusAreaCode = $evaluation->focusArea->code ?? '';

        // --- Step 4: Resolve recommendations ---
        $gaps = $this->extractGapsForRecommendations($evaluationJson);
        $recommendations = $this->recommendationResolver->resolve($focusAreaCode, $gaps);

        Log::info('Recommendations resolved for report', [
            'evaluation_id' => $evaluation->id,
            'gaps_count' => count($gaps),
            'recommendations_count' => count($recommendations),
        ]);

        // Use context data if available, otherwise re-fetch from DB
        $cvText = $ctx?->cvText ?? $evaluation->cvDocument?->text_extracted ?? '';
        $linkedinText = $ctx?->linkedinText ?? EvaluationEngineService::buildLinkedinText($evaluation->linkedinSnapshot);

        // --- Step 5: Call Prompt B (Reporting Engine) ---
        $prompt = $this->promptBuilder->buildReportPrompt(
            $evaluationJson,
            $recommendations,
            $cvText,
            $linkedinText
        );

        $this->modelName = $prompt['model_name'];

        $reportJson = $this->callOpenAi(
            $prompt['system'],
            $prompt['user'],
            $prompt['temperature'],
            16384,
            'Reporting Prompt B',
            $prompt['model_name']
        );

        // --- Persist to reports + cv_variants ---
        $report = $this->persistReport($evaluation, $reportJson);

        // --- Step 6: Store in analysis_cache ---
        $this->updateCache($evaluation, $evaluationJson, $reportJson);

        Log::info('Report generated', [
            'evaluation_id' => $evaluation->id,
            'report_id' => $report->id,
        ]);

        return [
            'report' => $report,
            'report_json' => $reportJson,
        ];
    }

    /**
     * Get existing reports for an evaluation.
     */
    public function getExistingReport(int $evaluationId): ?Report
    {
        return Report::where('evaluation_id', $evaluationId)
            ->where('report_type', 'SKILL_GAP')
            ->latest()
            ->first();
    }

    /**
     * Get the full report content for download.
     */
    public function getReportForDownload(int $evaluationId, string $reportType): ?array
    {
        $report = Report::where('evaluation_id', $evaluationId)
            ->where('report_type', $reportType)
            ->latest()
            ->first();

        if (!$report) {
            return null;
        }

        $result = [
            'report_type' => $report->report_type,
            'content' => $report->content_json,
        ];

        // For CV downloads, include variants
        if (in_array($reportType, ['CV_OPT'])) {
            $variants = CvVariant::where('evaluation_id', $evaluationId)->get();
            $result['cv_variants'] = $variants->map(function (CvVariant $v) {
                return [
                    'variant' => $v->variant,
                    'content_text' => $v->content_text,
                ];
            })->toArray();
        }

        return $result;
    }

    /**
     * Extract gaps from evaluation JSON in the format needed for recommendation resolution.
     */
    private function extractGapsForRecommendations(array $evaluationJson): array
    {
        $gaps = [];

        // From the gaps array
        foreach ($evaluationJson['gaps'] ?? [] as $gap) {
            $gaps[] = [
                'dimension_code' => $gap['dimension_code'] ?? null,
                'gap_type' => $gap['gap_type'] ?? 'Missing',
            ];
        }

        // Also check dimension_scores for low scores
        foreach ($evaluationJson['dimension_scores'] ?? [] as $dimScore) {
            $score = $dimScore['score_0_5'] ?? 0;
            if ($score < 3) {
                $dimensionCode = $dimScore['dimension_code'] ?? null;
                // Avoid duplicates
                $alreadyAdded = collect($gaps)->contains('dimension_code', $dimensionCode);
                if (!$alreadyAdded && $dimensionCode) {
                    $gapType = ($dimScore['detect_presence'] ?? 0) ? 'Weak evidence' : 'Missing';
                    $gaps[] = [
                        'dimension_code' => $dimensionCode,
                        'gap_type' => $gapType,
                    ];
                }
            }
        }

        return $gaps;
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
            }
        }

        throw new \RuntimeException("{$context}: Failed after {$maxAttempts} attempts.");
    }

    /**
     * Persist the report and CV variants.
     * Handles legacy V1, RPT_V3, and RPT_V4 schemas.
     */
    private function persistReport(Evaluation $evaluation, array $reportJson): Report
    {
        return DB::transaction(function () use ($evaluation, $reportJson) {
            $schemaVersion = $reportJson['meta']['version'] ?? '';
            $isModern = in_array($schemaVersion, ['RPT_V3', 'RPT_V4'], true);
            $dbVersion = $schemaVersion === 'RPT_V4' ? 'v4' : ($schemaVersion === 'RPT_V3' ? 'v3' : 'v1');

            if ($isModern) {
                // --- RPT_V3 / RPT_V4 schema ---

                // CV_OPT report — store cv_optimization section
                $cvOptReport = Report::create([
                    'evaluation_id' => $evaluation->id,
                    'report_type' => 'CV_OPT',
                    'format' => 'JSON',
                    'content_json' => $reportJson['cv_optimization'] ?? [],
                    'version' => $dbVersion,
                ]);

                // LINKEDIN_OPT report — store linkedin_optimization section
                Report::create([
                    'evaluation_id' => $evaluation->id,
                    'report_type' => 'LINKEDIN_OPT',
                    'format' => 'JSON',
                    'content_json' => $reportJson['linkedin_optimization'] ?? [],
                    'version' => $dbVersion,
                ]);

                // CV variants from cv_optimization.cv_download
                $cvDownload = $reportJson['cv_optimization']['cv_download'] ?? [];
                // RPT_V4 uses ats_compliant_text / premium_ats_compliant_text
                // RPT_V3 uses version_conservative / version_strong
                $atsText = $cvDownload['ats_compliant_text'] ?? $cvDownload['version_conservative'] ?? null;
                $premiumText = $cvDownload['premium_ats_compliant_text'] ?? $cvDownload['version_strong'] ?? null;
                if ($atsText) {
                    CvVariant::create([
                        'evaluation_id' => $evaluation->id,
                        'variant' => 'ATS',
                        'content_text' => $atsText,
                    ]);
                }
                if ($premiumText) {
                    CvVariant::create([
                        'evaluation_id' => $evaluation->id,
                        'variant' => 'PREMIUM_AUTHORITY',
                        'content_text' => $premiumText,
                    ]);
                }

                // SKILL_GAP report — backward compat, stores full response
                Report::create([
                    'evaluation_id' => $evaluation->id,
                    'report_type' => 'SKILL_GAP',
                    'format' => 'JSON',
                    'content_json' => $reportJson,
                    'version' => $dbVersion,
                ]);

                return $cvOptReport;
            }

            // --- Legacy V1 schema ---

            // Main skill gap report
            $report = Report::create([
                'evaluation_id' => $evaluation->id,
                'report_type' => 'SKILL_GAP',
                'format' => 'JSON',
                'content_json' => $reportJson,
                'version' => 'v1',
            ]);

            // LinkedIn improvements report
            if (isset($reportJson['linkedin_improvements'])) {
                Report::create([
                    'evaluation_id' => $evaluation->id,
                    'report_type' => 'LINKEDIN_OPT',
                    'format' => 'JSON',
                    'content_json' => $reportJson['linkedin_improvements'],
                    'version' => 'v1',
                ]);
            }

            // CV variants
            if (isset($reportJson['cv_download'])) {
                if (isset($reportJson['cv_download']['version_conservative'])) {
                    CvVariant::create([
                        'evaluation_id' => $evaluation->id,
                        'variant' => 'ATS',
                        'content_text' => $reportJson['cv_download']['version_conservative'],
                    ]);
                }

                if (isset($reportJson['cv_download']['version_strong'])) {
                    CvVariant::create([
                        'evaluation_id' => $evaluation->id,
                        'variant' => 'PREMIUM_AUTHORITY',
                        'content_text' => $reportJson['cv_download']['version_strong'],
                    ]);
                }
            }

            // CV optimization report entry
            Report::create([
                'evaluation_id' => $evaluation->id,
                'report_type' => 'CV_OPT',
                'format' => 'JSON',
                'content_json' => [
                    'cv_download' => $reportJson['cv_download'] ?? null,
                    'cv_previews' => $reportJson['cv_previews'] ?? null,
                ],
                'version' => 'v1',
            ]);

            return $report;
        });
    }

    /**
     * Update analysis cache with full evaluation + report data.
     */
    private function updateCache(Evaluation $evaluation, array $evaluationJson, array $reportJson): void
    {
        try {
            $profile = $evaluation->user->profile;
            $schemaVersion = $reportJson['meta']['version'] ?? '';
            $isModern = in_array($schemaVersion, ['RPT_V3', 'RPT_V4'], true);

            // RPT_V4: premium_ats_compliant_text, RPT_V3: version_strong, V1: cv_download.version_strong
            $cvDownload = $reportJson['cv_optimization']['cv_download'] ?? [];
            $improvedCv = $isModern
                ? ($cvDownload['premium_ats_compliant_text'] ?? $cvDownload['version_strong'] ?? null)
                : ($reportJson['cv_download']['version_strong'] ?? null);

            $this->cacheService->put($evaluation->user_id, [
                'input_hash' => $evaluation->cv_sha256 . '_' . $evaluation->linkedin_sha256,
                'linkedin_url' => $profile->linkedin_url ?? '',
                'focus_area_code' => $evaluation->focusArea->code ?? '',
                'target_role' => $evaluation->target_role,
                'target_country' => $evaluation->target_country,
                'role_readiness_index' => $evaluation->rri,
                'seniority_level' => $evaluation->detected_level,
                'skill_gap_report' => $evaluationJson,
                'improved_cv' => $improvedCv,
                'improved_linkedin' => $isModern
                    ? json_encode($reportJson['linkedin_optimization'] ?? [])
                    : (isset($reportJson['linkedin_improvements']) ? json_encode($reportJson['linkedin_improvements']) : null),
                'tokens_used' => null,
                'model_version' => $this->modelName ?? 'gpt-4o',
            ]);
        } catch (\Exception $e) {
            Log::warning('Failed to update analysis cache', [
                'evaluation_id' => $evaluation->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
