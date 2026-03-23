<?php

namespace App\Services;

use App\Models\AnalysisCache;
use Illuminate\Support\Facades\Log;

class CacheService
{
    /**
     * Compute a deterministic input hash for cache lookup.
     */
    public function computeInputHash(
        string $cvText,
        string $linkedinSha256,
        string $focusAreaCode,
        string $targetRole,
        string $targetCountry,
        string $promptVersion = ''
    ): string {
        return hash('sha256', implode('|', [
            $cvText,
            $linkedinSha256,
            $focusAreaCode,
            $targetRole,
            $targetCountry,
            $promptVersion,
        ]));
    }

    /**
     * Check if a cached result exists for the given user and input hash.
     */
    public function get(int $userId, string $inputHash): ?AnalysisCache
    {
        $cached = AnalysisCache::where('user_id', $userId)
            ->where('input_hash', $inputHash)
            ->first();

        if ($cached) {
            Log::info('Cache hit', [
                'user_id' => $userId,
                'input_hash' => substr($inputHash, 0, 12) . '...',
            ]);
        }

        return $cached;
    }

    /**
     * Store evaluation and report results in the cache.
     */
    public function put(int $userId, array $data): AnalysisCache
    {
        $cache = AnalysisCache::updateOrCreate(
            [
                'user_id' => $userId,
                'input_hash' => $data['input_hash'],
            ],
            [
                'linkedin_url' => $data['linkedin_url'] ?? '',
                'focus_area_code' => $data['focus_area_code'],
                'target_role' => $data['target_role'],
                'target_country' => $data['target_country'],
                'role_readiness_index' => $data['role_readiness_index'] ?? null,
                'seniority_level' => $data['seniority_level'] ?? null,
                'skill_gap_report' => $data['skill_gap_report'] ?? null,
                'improved_cv' => $data['improved_cv'] ?? null,
                'improved_linkedin' => $data['improved_linkedin'] ?? null,
                'tokens_used' => $data['tokens_used'] ?? null,
                'model_version' => $data['model_version'] ?? null,
            ]
        );

        Log::info('Cache stored', [
            'user_id' => $userId,
            'input_hash' => substr($data['input_hash'], 0, 12) . '...',
        ]);

        return $cache;
    }

    /**
     * Invalidate all cache entries for a user.
     */
    public function invalidate(int $userId): int
    {
        $deleted = AnalysisCache::where('user_id', $userId)->delete();

        Log::info('Cache invalidated', [
            'user_id' => $userId,
            'entries_deleted' => $deleted,
        ]);

        return $deleted;
    }
}
