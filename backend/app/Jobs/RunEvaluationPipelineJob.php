<?php

namespace App\Jobs;

use App\Models\Evaluation;
use App\Models\User;
use App\Services\CacheService;
use App\Services\EvaluationContextBuilder;
use App\Services\EvaluationEngineService;
use App\Services\ReportingEngineService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RunEvaluationPipelineJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 600;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * The maximum number of unhandled exceptions to allow before failing.
     */
    public int $maxExceptions = 1;

    public function __construct(
        private int $userId,
        private int $evaluationId,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(
        EvaluationContextBuilder $contextBuilder,
        EvaluationEngineService $evaluationEngine,
        ReportingEngineService $reportingEngine,
        CacheService $cacheService,
    ): void {
        $user = User::findOrFail($this->userId);
        $evaluation = Evaluation::findOrFail($this->evaluationId);

        try {
            // Step 1: Build context (CV extraction, LinkedIn snapshot, intelligence)
            $this->updateProgress($evaluation, Evaluation::STATUS_RUNNING, 'cv_processing');

            $ctx = $contextBuilder->build($user);

            // Step 2: Check cache (shortcut)
            $cached = $cacheService->get($user->id, $ctx->inputHash);
            if ($cached && $cached->skill_gap_report) {
                $existingEval = Evaluation::where('user_id', $user->id)
                    ->where('status', Evaluation::STATUS_COMPLETED)
                    ->where('id', '!=', $evaluation->id)
                    ->latest()
                    ->first();

                if ($existingEval) {
                    // Copy key fields from existing evaluation
                    $evaluation->update([
                        'status' => Evaluation::STATUS_COMPLETED,
                        'progress_step' => 'completed',
                        'completed_at' => now(),
                        'focus_area_id' => $existingEval->focus_area_id,
                        'rri' => $existingEval->rri,
                        'ats_score' => $existingEval->ats_score,
                        'ai_index' => $existingEval->ai_index,
                        'market_fit' => $existingEval->market_fit,
                        'confidence' => $existingEval->confidence,
                    ]);

                    Log::info('Evaluation resolved from cache (async)', [
                        'user_id' => $this->userId,
                        'evaluation_id' => $this->evaluationId,
                        'cached_eval_id' => $existingEval->id,
                    ]);
                    return;
                }
            }

            // Step 3: Call Prompt A (AI Evaluation)
            $this->updateProgress($evaluation, Evaluation::STATUS_RUNNING, 'ai_evaluation');

            // Fill in required fields now that context is available
            $evaluation->update([
                'focus_area_id' => $ctx->focusArea->id,
                'cv_document_id' => $ctx->cvDocument?->id,
                'cv_sha256' => $ctx->cvDocument?->sha256 ?? hash('sha256', ''),
                'linkedin_snapshot_id' => $ctx->linkedinSnapshot->id,
                'linkedin_sha256' => $ctx->linkedinSnapshot->sha256,
                'jd_cluster_id' => $ctx->jdCluster?->id,
            ]);

            $evalResult = $evaluationEngine->evaluateWithExistingRecord($user, $evaluation, $ctx);

            // Step 4: Generate report (Prompt B)
            $this->updateProgress($evaluation, Evaluation::STATUS_RUNNING, 'generating_report');

            $evaluation->refresh();
            $reportingEngine->generateReport(
                $evalResult['evaluation'],
                $evalResult['evaluation_json'],
                $evalResult['context']
            );

            // Step 5: Finalize
            $this->updateProgress($evaluation, Evaluation::STATUS_RUNNING, 'saving_results');

            // Mark completed (completeEvaluation already set status=completed,
            // but we need to set progress_step too)
            $evaluation->update([
                'status' => Evaluation::STATUS_COMPLETED,
                'progress_step' => 'completed',
                'completed_at' => now(),
            ]);

            Log::info('Evaluation pipeline completed (async)', [
                'user_id' => $this->userId,
                'evaluation_id' => $this->evaluationId,
            ]);
        } catch (\Throwable $e) {
            Log::error('Evaluation pipeline job failed', [
                'user_id' => $this->userId,
                'evaluation_id' => $this->evaluationId,
                'error' => $e->getMessage(),
            ]);

            $evaluation->update([
                'status' => Evaluation::STATUS_FAILED,
                'progress_step' => null,
                'error_message' => Str::limit($e->getMessage(), 500),
                'completed_at' => now(),
            ]);
        }
    }

    /**
     * Handle a job failure (e.g., timeout).
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Evaluation pipeline job failed (handler)', [
            'user_id' => $this->userId,
            'evaluation_id' => $this->evaluationId,
            'error' => $exception->getMessage(),
        ]);

        Evaluation::where('id', $this->evaluationId)->update([
            'status' => Evaluation::STATUS_FAILED,
            'progress_step' => null,
            'error_message' => Str::limit($exception->getMessage(), 500),
            'completed_at' => now(),
        ]);
    }

    /**
     * Update evaluation progress step.
     */
    private function updateProgress(Evaluation $evaluation, string $status, string $step): void
    {
        $evaluation->update([
            'status' => $status,
            'progress_step' => $step,
        ]);
    }
}
