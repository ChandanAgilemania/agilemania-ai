<?php

namespace App\Jobs;

use App\Models\GeneratedCv;
use App\Models\User;
use App\Services\CvGenerationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RunCvGenerationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 300;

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
        private int $generatedCvId,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(CvGenerationService $cvGenerationService): void
    {
        $generatedCv = GeneratedCv::findOrFail($this->generatedCvId);
        $evaluation = $generatedCv->evaluation;

        try {
            $generatedCv->update([
                'status' => GeneratedCv::STATUS_RUNNING,
                'progress_step' => 'generating_cv',
                'started_at' => now(),
            ]);

            $cvGenerationService->generate($evaluation, $generatedCv);

            $generatedCv->update([
                'status' => GeneratedCv::STATUS_COMPLETED,
                'progress_step' => 'completed',
                'completed_at' => now(),
            ]);

            Log::info('CV Generation job completed', [
                'user_id' => $this->userId,
                'generated_cv_id' => $this->generatedCvId,
            ]);
        } catch (\Throwable $e) {
            Log::error('CV Generation job failed', [
                'user_id' => $this->userId,
                'generated_cv_id' => $this->generatedCvId,
                'error' => $e->getMessage(),
            ]);

            $generatedCv->update([
                'status' => GeneratedCv::STATUS_FAILED,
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
        Log::error('CV Generation job failed (handler)', [
            'user_id' => $this->userId,
            'generated_cv_id' => $this->generatedCvId,
            'error' => $exception->getMessage(),
        ]);

        GeneratedCv::where('id', $this->generatedCvId)->update([
            'status' => GeneratedCv::STATUS_FAILED,
            'progress_step' => null,
            'error_message' => Str::limit($exception->getMessage(), 500),
            'completed_at' => now(),
        ]);
    }
}
