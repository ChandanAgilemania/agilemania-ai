<?php

namespace App\Jobs;

use App\Models\NarrativeBuild;
use App\Services\NarrativeBuilderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RunNarrativeBuilderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries = 1;
    public int $maxExceptions = 1;

    public function __construct(
        private int $userId,
        private int $narrativeBuildId,
    ) {}

    public function handle(NarrativeBuilderService $service): void
    {
        $build = NarrativeBuild::findOrFail($this->narrativeBuildId);
        $evaluation = $build->evaluation;

        try {
            $build->update([
                'status' => NarrativeBuild::STATUS_RUNNING,
                'progress_step' => 'generating_narrative',
                'started_at' => now(),
            ]);

            $service->generate($evaluation, $build);

            $build->update([
                'status' => NarrativeBuild::STATUS_COMPLETED,
                'progress_step' => 'completed',
                'completed_at' => now(),
            ]);

            Log::info('Narrative Builder job completed', [
                'user_id' => $this->userId,
                'narrative_build_id' => $this->narrativeBuildId,
            ]);
        } catch (\Throwable $e) {
            Log::error('Narrative Builder job failed', [
                'user_id' => $this->userId,
                'narrative_build_id' => $this->narrativeBuildId,
                'error' => $e->getMessage(),
            ]);

            $build->update([
                'status' => NarrativeBuild::STATUS_FAILED,
                'progress_step' => null,
                'error_message' => Str::limit($e->getMessage(), 500),
                'completed_at' => now(),
            ]);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Narrative Builder job failed (handler)', [
            'user_id' => $this->userId,
            'narrative_build_id' => $this->narrativeBuildId,
            'error' => $exception->getMessage(),
        ]);

        NarrativeBuild::where('id', $this->narrativeBuildId)->update([
            'status' => NarrativeBuild::STATUS_FAILED,
            'progress_step' => null,
            'error_message' => Str::limit($exception->getMessage(), 500),
            'completed_at' => now(),
        ]);
    }
}
