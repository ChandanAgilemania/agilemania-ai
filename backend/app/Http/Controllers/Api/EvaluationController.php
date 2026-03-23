<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientCreditsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DownloadReportRequest;
use App\Http\Resources\EvaluationResource;
use App\Http\Resources\ReportResource;
use App\Jobs\RunCvGenerationJob;
use App\Jobs\RunEvaluationPipelineJob;
use App\Models\CvVariant;
use App\Models\GeneratedCv;
use App\Models\Dimension;
use App\Models\Evaluation;
use App\Models\FocusArea;
use App\Models\LearningGoal;
use App\Models\Report;
use App\Models\User;
use App\Services\CacheService;
use App\Services\CreditService;
use App\Services\CvGenerationService;
use App\Services\DownloadService;
use App\Services\EvaluationEngineService;
use App\Services\PdfReportService;
use App\Services\ReportingEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EvaluationController extends Controller
{
    public function __construct(
        private EvaluationEngineService $evaluationEngine,
        private ReportingEngineService $reportingEngine,
        private DownloadService $downloadService,
        private CreditService $creditService,
        private CvGenerationService $cvGenerationService,
    ) {}

    /**
     * Start the evaluation pipeline (async via queue).
     * Returns cached result synchronously or dispatches a background job.
     *
     * POST /api/v1/evaluate
     */
    public function evaluate(Request $request): JsonResponse
    {
        $user = $request->user();

        // Ensure profile is confirmed
        $profile = $user->profile;
        if (!$profile || $profile->status !== 'confirmed') {
            return response()->json([
                'message' => 'Please complete and confirm your profile before running an evaluation.',
            ], 422);
        }

        // Check for already-running evaluation
        $running = Evaluation::where('user_id', $user->id)
            ->whereIn('status', [Evaluation::STATUS_PENDING, Evaluation::STATUS_RUNNING])
            ->first();

        if ($running) {
            return response()->json([
                'message' => 'Evaluation already in progress.',
                'evaluation_id' => $running->id,
                'status' => $running->status,
                'progress_step' => $running->progress_step,
            ], 409);
        }

        $forceReanalysis = $request->boolean('force', false);

        // Quick cache check: if cached and not forced, return synchronously (no credit charge)
        if (!$forceReanalysis) {
            try {
                $ctx = $this->evaluationEngine->buildContextOnly($user);
                $cached = app(CacheService::class)->get($user->id, $ctx->inputHash);

                if ($cached && $cached->skill_gap_report) {
                    $existingEvaluation = Evaluation::where('user_id', $user->id)
                        ->where('status', Evaluation::STATUS_COMPLETED)
                        ->latest()
                        ->first();

                    if ($existingEvaluation) {
                        $existingEvaluation->load(['evaluationDimensions.dimension', 'reports', 'cvVariants']);
                        $existingReport = $this->reportingEngine->getExistingReport($existingEvaluation->id);

                        return response()->json([
                            'message' => 'Evaluation retrieved from cache.',
                            'from_cache' => true,
                            'evaluation' => new EvaluationResource($existingEvaluation),
                            'report_preview' => $this->buildReportPreview($existingReport?->content_json),
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Cache check failed, proceeding with async evaluation', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        } else {
            // Force re-analysis: invalidate cache
            try {
                app(CacheService::class)->invalidate($user->id);
            } catch (\Exception $e) {
                Log::warning('Cache invalidation failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Credit check and deduction (admin users are exempt)
        if ($user->role !== User::ROLE_ADMIN) {
            if (!$user->hasCredits(1)) {
                return response()->json([
                    'message' => 'Insufficient credits. You need 1 credit to run an evaluation.',
                    'credits_available' => $user->credits,
                    'credits_required' => 1,
                ], 403);
            }

            try {
                $this->creditService->deduct($user, 1, 'CV & career evaluation');
            } catch (InsufficientCreditsException $e) {
                return $e->render();
            }
        }

        // Resolve focus_area_id from the profile's focus_area code or name
        $focusAreaId = FocusArea::where('code', $profile->focus_area)
            ->orWhere('name', $profile->focus_area)
            ->value('id');

        if (!$focusAreaId) {
            return response()->json([
                'message' => 'Could not resolve focus area. Please update your profile and try again.',
            ], 422);
        }

        // Create evaluation record in pending state
        $evaluation = Evaluation::create([
            'user_id' => $user->id,
            'status' => Evaluation::STATUS_PENDING,
            'progress_step' => 'starting',
            'started_at' => now(),
            'focus_area_id' => $focusAreaId,
            'target_role' => $profile->target_role,
            'target_country' => $profile->location,
            'cv_sha256' => hash('sha256', ''),
            'linkedin_sha256' => hash('sha256', ''),
        ]);

        // Dispatch the pipeline job
        RunEvaluationPipelineJob::dispatch($user->id, $evaluation->id);

        return response()->json([
            'message' => 'Evaluation started.',
            'evaluation_id' => $evaluation->id,
            'status' => 'pending',
            'progress_step' => 'starting',
        ], 202);
    }

    /**
     * Get evaluation status for the current user.
     * Returns in-progress evaluations first, then completed ones.
     *
     * GET /api/v1/evaluation/status
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        // Check for pending/running evaluations first
        $evaluation = Evaluation::where('user_id', $user->id)
            ->whereIn('status', [Evaluation::STATUS_PENDING, Evaluation::STATUS_RUNNING])
            ->latest()
            ->first();

        // If no in-progress evaluation, check for completed
        if (!$evaluation) {
            $evaluation = $this->evaluationEngine->getExistingEvaluation($user);
        }

        if (!$evaluation) {
            return response()->json([
                'has_evaluation' => false,
                'evaluation_id' => null,
                'status' => null,
                'progress_step' => null,
                'error_message' => null,
                'summary' => null,
                'created_at' => null,
            ]);
        }

        $response = [
            'has_evaluation' => true,
            'evaluation_id' => $evaluation->id,
            'status' => $evaluation->status ?? 'completed',
            'progress_step' => $evaluation->progress_step,
            'error_message' => $evaluation->status === Evaluation::STATUS_FAILED
                ? $evaluation->error_message
                : null,
            'created_at' => $evaluation->created_at->toIso8601String(),
        ];

        // Include summary only when completed
        if ($evaluation->status === Evaluation::STATUS_COMPLETED) {
            $evaluation->loadMissing(['evaluationDimensions', 'reports']);
            $response['summary'] = [
                'rri' => $evaluation->rri,
                'ats_score' => $evaluation->ats_score,
                'ai_index' => $evaluation->ai_index,
                'market_fit' => $evaluation->market_fit,
                'confidence' => $evaluation->confidence,
                'dimension_count' => $evaluation->evaluationDimensions->count(),
                'report_count' => $evaluation->reports->count(),
            ];
        } else {
            $response['summary'] = null;
        }

        return response()->json($response);
    }

    /**
     * Get full evaluation results after async completion.
     *
     * GET /api/v1/evaluation/{evaluationId}/results
     */
    public function results(Request $request, int $evaluationId): JsonResponse
    {
        $user = $request->user();

        $evaluation = Evaluation::where('id', $evaluationId)
            ->where('user_id', $user->id)
            ->where('status', Evaluation::STATUS_COMPLETED)
            ->first();

        if (!$evaluation) {
            return response()->json(['message' => 'Evaluation not found or not completed.'], 404);
        }

        $evaluation->load(['evaluationDimensions.dimension', 'reports', 'cvVariants']);
        $report = $this->reportingEngine->getExistingReport($evaluation->id);

        return response()->json([
            'message' => 'Evaluation completed successfully.',
            'from_cache' => false,
            'evaluation' => new EvaluationResource($evaluation),
            'report_preview' => $this->buildReportPreview($report?->content_json),
        ]);
    }

    /**
     * Get report content for viewing (no credit deduction).
     *
     * GET /api/v1/evaluation/{evaluationId}/report/{reportType}
     */
    public function viewReport(Request $request, int $evaluationId, string $reportType): JsonResponse
    {
        $user = $request->user();

        // Verify ownership
        $evaluation = Evaluation::where('id', $evaluationId)
            ->where('user_id', $user->id)
            ->first();

        if (!$evaluation) {
            return response()->json(['message' => 'Evaluation not found.'], 404);
        }

        // Validate report_type
        if (!in_array($reportType, ['CV_OPT', 'LINKEDIN_OPT', 'SKILL_GAP'])) {
            return response()->json(['message' => 'Invalid report type.'], 422);
        }

        $report = Report::where('evaluation_id', $evaluationId)
            ->where('report_type', $reportType)
            ->latest()
            ->first();

        if (!$report) {
            return response()->json(['message' => 'Report not found.'], 404);
        }

        $result = [
            'report_type' => $report->report_type,
            'version' => $report->version,
            'content' => $report->content_json,
        ];

        // For CV_OPT, include variants
        if ($reportType === 'CV_OPT') {
            $variants = CvVariant::where('evaluation_id', $evaluationId)->get();
            $result['cv_variants'] = $variants->map(fn (CvVariant $v) => [
                'variant' => $v->variant,
                'content_text' => $v->content_text,
            ])->toArray();
        }

        return response()->json($result);
    }

    /**
     * Download a full report (deducts credits).
     *
     * POST /api/v1/report/download
     */
    public function download(DownloadReportRequest $request): JsonResponse|\Illuminate\Http\Response|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $user = $request->user();
        $evaluationId = $request->validated()['evaluation_id'];
        $reportType = $request->validated()['report_type'];
        $format = $request->input('format', 'pdf');

        $result = $this->downloadService->download($user, $evaluationId, $reportType, $format);

        if ($result['type'] === 'pdf') {
            return $result['pdf']->download($result['filename']);
        }

        if ($result['type'] === 'docx') {
            return response()->download(
                $result['path'],
                $result['filename'],
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
            )->deleteFileAfterSend(true);
        }

        // Refresh user to get updated credits
        $user->refresh();

        return response()->json([
            'message' => 'Report downloaded successfully.',
            'credits_remaining' => $user->credits,
            'report' => $result['data'],
        ]);
    }

    /**
     * Trigger premium CV generation for an evaluation.
     *
     * POST /api/v1/evaluation/{evaluationId}/generate-cv
     */
    public function generateCv(Request $request, int $evaluationId): JsonResponse
    {
        $user = $request->user();

        $evaluation = Evaluation::where('id', $evaluationId)
            ->where('user_id', $user->id)
            ->first();

        if (!$evaluation) {
            return response()->json(['message' => 'Evaluation not found.'], 404);
        }

        if ($evaluation->status !== Evaluation::STATUS_COMPLETED) {
            return response()->json(['message' => 'Evaluation must be completed before generating a CV.'], 422);
        }

        // Check for existing generated CV
        $existing = GeneratedCv::where('evaluation_id', $evaluationId)
            ->where('user_id', $user->id)
            ->latest()
            ->first();

        if ($existing) {
            if (in_array($existing->status, [GeneratedCv::STATUS_PENDING, GeneratedCv::STATUS_RUNNING])) {
                return response()->json([
                    'message' => 'CV generation already in progress.',
                    'generated_cv_id' => $existing->id,
                    'status' => $existing->status,
                    'progress_step' => $existing->progress_step,
                ], 409);
            }

            if ($existing->status === GeneratedCv::STATUS_COMPLETED) {
                return response()->json([
                    'message' => 'Premium CV already generated.',
                    'generated_cv_id' => $existing->id,
                    'status' => 'completed',
                    'already_exists' => true,
                ]);
            }
        }

        // Credit check and deduction (admin users are exempt)
        if ($user->role !== User::ROLE_ADMIN) {
            if (!$user->hasCredits(1)) {
                return response()->json([
                    'message' => 'Insufficient credits. You need 1 credit to generate a premium CV.',
                    'credits_available' => $user->credits,
                    'credits_required' => 1,
                ], 403);
            }

            try {
                $this->creditService->deduct($user, 1, 'Premium CV generation');
            } catch (\App\Exceptions\InsufficientCreditsException $e) {
                return $e->render();
            }
        }

        // Create GeneratedCv record
        $generatedCv = GeneratedCv::create([
            'evaluation_id' => $evaluationId,
            'user_id' => $user->id,
            'status' => GeneratedCv::STATUS_PENDING,
            'progress_step' => 'starting',
        ]);

        // Dispatch the job
        RunCvGenerationJob::dispatch($user->id, $generatedCv->id);

        return response()->json([
            'message' => 'CV generation started.',
            'generated_cv_id' => $generatedCv->id,
            'status' => 'pending',
        ], 202);
    }

    /**
     * Get the status of CV generation for an evaluation.
     *
     * GET /api/v1/evaluation/{evaluationId}/generated-cv/status
     */
    public function generatedCvStatus(Request $request, int $evaluationId): JsonResponse
    {
        $user = $request->user();

        $generatedCv = GeneratedCv::where('evaluation_id', $evaluationId)
            ->where('user_id', $user->id)
            ->latest()
            ->first();

        if (!$generatedCv) {
            return response()->json([
                'has_generated_cv' => false,
                'generated_cv_id' => null,
                'status' => null,
                'progress_step' => null,
            ]);
        }

        return response()->json([
            'has_generated_cv' => true,
            'generated_cv_id' => $generatedCv->id,
            'status' => $generatedCv->status,
            'progress_step' => $generatedCv->progress_step,
            'error_message' => $generatedCv->error_message,
        ]);
    }

    /**
     * View the full generated CV result (no credit deduction).
     *
     * GET /api/v1/evaluation/{evaluationId}/generated-cv
     */
    public function viewGeneratedCv(Request $request, int $evaluationId): JsonResponse
    {
        $user = $request->user();

        $generatedCv = GeneratedCv::where('evaluation_id', $evaluationId)
            ->where('user_id', $user->id)
            ->where('status', GeneratedCv::STATUS_COMPLETED)
            ->latest()
            ->first();

        if (!$generatedCv) {
            return response()->json(['message' => 'No generated CV found.'], 404);
        }

        return response()->json([
            'generated_cv_id' => $generatedCv->id,
            'evaluation_id' => $generatedCv->evaluation_id,
            'status' => $generatedCv->status,
            'content_json' => $generatedCv->content_json,
            'final_cv_text' => $generatedCv->final_cv_text,
        ]);
    }

    /**
     * Build a preview-safe version of the report (no credit deduction).
     * Handles V1, RPT_V3, and RPT_V4 schemas.
     */
    private function buildReportPreview(?array $reportJson): array
    {
        if (!$reportJson) {
            return [
                'available' => false,
            ];
        }

        $schemaVersion = $reportJson['meta']['version'] ?? '';
        $isModern = in_array($schemaVersion, ['RPT_V3', 'RPT_V4'], true);

        if ($isModern) {
            $cvOpt = $reportJson['cv_optimization'] ?? [];
            $linkedinOpt = $reportJson['linkedin_optimization'] ?? [];

            // RPT_V4 uses dimension_rows; RPT_V3 uses gap_table
            $dimensionPreview = array_slice($cvOpt['dimension_rows'] ?? $cvOpt['gap_table'] ?? [], 0, 6);

            return [
                'available' => true,
                'schema_version' => $schemaVersion,
                'scores' => $cvOpt['before_scores'] ?? [],
                'gap_table_preview' => $dimensionPreview,
                'cv_previews' => $cvOpt['cv_previews'] ?? null,
                'linkedin_headline_options' => $linkedinOpt['headline_options'] ?? [],
                'roadmap_preview' => [
                    'short_term_count' => count($cvOpt['roadmap']['short_term_0_2w'] ?? []),
                    'near_term_count' => count($cvOpt['roadmap']['near_term_2_12w'] ?? []),
                    'long_term_count' => count($cvOpt['roadmap']['long_term_3_12m'] ?? []),
                ],
            ];
        }

        // Legacy V1 schema
        $skillGapReport = $reportJson['skill_gap_report'] ?? [];

        return [
            'available' => true,
            'schema_version' => 'V1',
            'skill_gap_summary' => [
                'title' => $skillGapReport['title'] ?? null,
                'executive_summary_bullets' => $skillGapReport['executive_summary_bullets'] ?? [],
                'scores' => $skillGapReport['scores'] ?? [],
                'strengths' => $this->enrichWithDimensionNames(
                    array_slice($skillGapReport['strengths'] ?? [], 0, 6)
                ),
                'critical_gaps' => $this->enrichWithDimensionNames(
                    array_slice($skillGapReport['critical_gaps'] ?? [], 0, 6)
                ),
            ],
            'cv_previews' => $reportJson['cv_previews'] ?? null,
            'linkedin_gap_summary' => $reportJson['linkedin_improvements']['gap_summary'] ?? null,
        ];
    }

    /**
     * Enrich strength/gap items with human-readable dimension names.
     */
    private function enrichWithDimensionNames(array $items): array
    {
        $codes = collect($items)
            ->filter(fn ($item) => is_array($item) && isset($item['dimension_code']))
            ->pluck('dimension_code')
            ->unique()
            ->values()
            ->toArray();

        if (empty($codes)) {
            return $items;
        }

        $dimensions = Dimension::whereIn('code', $codes)
            ->pluck('name', 'code')
            ->toArray();

        return array_map(function ($item) use ($dimensions) {
            if (is_array($item) && isset($item['dimension_code'])) {
                $item['dimension_name'] = $dimensions[$item['dimension_code']] ?? null;
            }

            return $item;
        }, $items);
    }

    /**
     * Get learning goals for the user's focus area.
     *
     * GET /api/v1/evaluation/learning-goals
     */
    public function learningGoals(Request $request): JsonResponse
    {
        $user = $request->user();

        // Find the latest completed evaluation
        $evaluation = Evaluation::where('user_id', $user->id)
            ->where('status', Evaluation::STATUS_COMPLETED)
            ->latest()
            ->first();

        if (!$evaluation || !$evaluation->focus_area_id) {
            return response()->json([
                'has_data' => false,
                'focus_area_name' => null,
                'learning' => null,
                'mentoring' => null,
                'coaching' => null,
            ]);
        }

        $learningGoal = LearningGoal::where('focus_area_id', $evaluation->focus_area_id)->first();

        if (!$learningGoal) {
            return response()->json([
                'has_data' => false,
                'focus_area_name' => $evaluation->focusArea?->name,
                'learning' => null,
                'mentoring' => null,
                'coaching' => null,
            ]);
        }

        return response()->json([
            'has_data' => true,
            'focus_area_name' => $evaluation->focusArea?->name,
            'learning' => [
                'core' => $learningGoal->toItemsArray('core'),
                'agile' => $learningGoal->toItemsArray('agile'),
                'ai' => $learningGoal->toItemsArray('ai'),
            ],
            'mentoring' => trim($learningGoal->mentoring ?? ''),
            'coaching' => trim($learningGoal->coaching ?? ''),
        ]);
    }
}
