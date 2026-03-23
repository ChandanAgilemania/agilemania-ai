<?php

namespace App\Jobs;

use App\Models\CrsScan;
use App\Models\User;
use App\Services\PromptService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use OpenAI\Laravel\Facades\OpenAI;

class RunCareerRiskScannerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries = 1;
    public int $maxExceptions = 1;

    public function __construct(
        private int $userId,
        private int $scanId,
    ) {}

    public function handle(PromptService $promptService): void
    {
        $user = User::findOrFail($this->userId);
        $scan = CrsScan::findOrFail($this->scanId);

        try {
            $scan->update([
                'status' => CrsScan::STATUS_RUNNING,
                'started_at' => now(),
            ]);

            // Load prompt
            $prompt = $promptService->loadPrompt('CAREER_RISK_SCANNER');

            // Build profile data from user profile
            $profile = $user->profile;
            $profileData = json_encode([
                'name' => $profile->parsed_name ?? $user->name,
                'current_job_title' => $profile->parsed_current_job_title ?? null,
                'experience_years' => $profile->parsed_experience_years ?? null,
                'focus_area' => $profile->focus_area ?? null,
                'target_role' => $profile->target_role ?? null,
                'location' => $profile->location ?? null,
            ], JSON_PRETTY_PRINT);

            // Build answers as readable text
            $answersJson = json_encode($scan->answers_json, JSON_PRETTY_PRINT);

            // Hydrate prompt
            $userPrompt = $promptService->hydrate($prompt['user'], [
                'profile_data' => $profileData,
                'answers_json' => $answersJson,
                'd1' => $scan->d1_score,
                'd2' => $scan->d2_score,
                'd3' => $scan->d3_score,
                'd4' => $scan->d4_score,
                'd5' => $scan->d5_score,
                'd6' => $scan->d6_score,
                'risk_score' => $scan->final_risk_score,
                'risk_band' => $scan->risk_band,
                'confidence_signal' => $scan->confidence_signal ?? 'Not provided',
            ]);

            // Call OpenAI
            $response = OpenAI::chat()->create([
                'model' => $prompt['model_name'],
                'messages' => [
                    ['role' => 'system', 'content' => $prompt['system']],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'response_format' => ['type' => 'json_object'],
                'temperature' => $prompt['temperature'],
                'max_tokens' => 4000,
            ]);

            $content = $response->choices[0]->message->content;
            $parsed = json_decode($content, true);

            if (!is_array($parsed)) {
                throw new \RuntimeException('OpenAI returned non-JSON response for career risk scanner.');
            }

            $scan->update([
                'report_json' => $parsed,
                'status' => CrsScan::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            Log::info('Career Risk Scanner completed', [
                'user_id' => $this->userId,
                'scan_id' => $this->scanId,
            ]);
        } catch (\Throwable $e) {
            Log::error('Career Risk Scanner job failed', [
                'user_id' => $this->userId,
                'scan_id' => $this->scanId,
                'error' => $e->getMessage(),
            ]);

            $scan->update([
                'status' => CrsScan::STATUS_FAILED,
                'error_message' => Str::limit($e->getMessage(), 500),
                'completed_at' => now(),
            ]);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Career Risk Scanner job failed (handler)', [
            'user_id' => $this->userId,
            'scan_id' => $this->scanId,
            'error' => $exception->getMessage(),
        ]);

        CrsScan::where('id', $this->scanId)->update([
            'status' => CrsScan::STATUS_FAILED,
            'error_message' => Str::limit($exception->getMessage(), 500),
            'completed_at' => now(),
        ]);
    }
}
