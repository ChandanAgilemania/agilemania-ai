<?php

namespace App\Services;

use App\Models\PromptVersion;
use Illuminate\Support\Facades\Log;

class PromptService
{
    /**
     * Load the active prompt for a given engine type.
     *
     * @param string $engineType 'EVALUATION' or 'REPORTING'
     * @param int|null $focusAreaId Optional focus-area-specific override
     * @return array{system: string, user: string, model_name: string, temperature: float, version: string}
     */
    public function loadPrompt(string $engineType, ?int $focusAreaId = null): array
    {
        // Try focus-area-specific prompt first, then global fallback
        $promptVersion = null;

        if ($focusAreaId) {
            $promptVersion = PromptVersion::active()
                ->where('engine_type', $engineType)
                ->where('focus_area_id', $focusAreaId)
                ->first();
        }

        if (!$promptVersion) {
            $promptVersion = PromptVersion::active()
                ->where('engine_type', $engineType)
                ->whereNull('focus_area_id')
                ->first();
        }

        if (!$promptVersion) {
            throw new \RuntimeException("No active prompt found for engine_type={$engineType}");
        }

        $sections = $this->parseSections($promptVersion->prompt_content);

        Log::info('Prompt loaded from DB', [
            'engine_type' => $engineType,
            'version' => $promptVersion->version,
            'model' => $promptVersion->model_name,
        ]);

        return [
            'system' => $sections['system'],
            'user' => $sections['user'],
            'model_name' => $promptVersion->model_name,
            'temperature' => (float) $promptVersion->temperature,
            'version' => $promptVersion->version,
        ];
    }

    /**
     * Parse SYSTEM/USER sections from prompt_content.
     *
     * Expected format:
     *   SYSTEM:
     *   ...system text...
     *
     *   USER:
     *   ...user text...
     *
     * @return array{system: string, user: string}
     */
    private function parseSections(string $promptContent): array
    {
        // Split on the USER: marker
        $parts = preg_split('/\nUSER:\s*\n/', $promptContent, 2);

        if (count($parts) < 2) {
            // No USER: marker found — treat entire content as user prompt
            return [
                'system' => '',
                'user' => trim($promptContent),
            ];
        }

        $systemPart = $parts[0];
        $userPart = $parts[1];

        // Strip the SYSTEM: prefix
        $systemPart = preg_replace('/^SYSTEM:\s*\n?/', '', $systemPart);

        return [
            'system' => trim($systemPart),
            'user' => trim($userPart),
        ];
    }

    /**
     * Replace {{placeholders}} with actual data values.
     */
    public function hydrate(string $template, array $placeholders): string
    {
        foreach ($placeholders as $key => $value) {
            $template = str_replace('{{' . $key . '}}', (string) $value, $template);
        }

        return $template;
    }

    /**
     * Get the active prompt version string for cache key computation.
     */
    public function getActiveVersion(string $engineType): string
    {
        $promptVersion = PromptVersion::active()
            ->where('engine_type', $engineType)
            ->whereNull('focus_area_id')
            ->first();

        return $promptVersion ? $promptVersion->version : '';
    }
}
