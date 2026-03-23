<?php

namespace App\Services;

use App\Models\FocusAreaDimensionAliasMap;
use App\Models\RecommendationCatalog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class RecommendationResolverService
{
    /**
     * Resolve recommendation catalog entries for each gap identified in the evaluation.
     *
     * Mapping algorithm (verified across all 10 focus areas):
     * 1. Each dimension has a code like PRO-D06 (prefix-D+number)
     * 2. Each focus area's alias map uses a different prefix: PM-D06 for PRODUCT_MANAGEMENT
     * 3. The suffix number (06) is the same in both systems
     * 4. We extract the alias prefix from focus_area_dimension_alias_map for this focus_area_code
     * 5. Then construct: {alias_prefix}-D{suffix_number}
     * 6. Lookup recommendation_catalog by (focus_area_code, dimension_alias, gap_type)
     *
     * @param string $focusAreaCode e.g., 'PRODUCT_MANAGEMENT'
     * @param array $gaps Array of gaps from Prompt A, each with dimension_code and gap_type
     * @return array Array of matched recommendation rows
     */
    public function resolve(string $focusAreaCode, array $gaps): array
    {
        if (empty($gaps)) {
            return [];
        }

        // Get the alias prefix for this focus area (e.g., 'PM' from 'PM-D01')
        $aliasPrefix = $this->getAliasPrefix($focusAreaCode);

        if (!$aliasPrefix) {
            Log::warning('No alias prefix found for focus area', [
                'focus_area_code' => $focusAreaCode,
            ]);
            return [];
        }

        $recommendations = [];

        foreach ($gaps as $gap) {
            $dimensionCode = $gap['dimension_code'] ?? null;
            $gapType = $gap['gap_type'] ?? null;

            if (!$dimensionCode || !$gapType) {
                continue;
            }

            // Extract suffix number from dimension code (e.g., PRO-D06 → 06)
            $suffixNumber = $this->extractSuffixNumber($dimensionCode);

            if ($suffixNumber === null) {
                Log::warning('Could not extract suffix from dimension code', [
                    'dimension_code' => $dimensionCode,
                ]);
                continue;
            }

            // Construct the alias (e.g., PM-D06)
            $dimensionAlias = $aliasPrefix . '-D' . str_pad($suffixNumber, 2, '0', STR_PAD_LEFT);

            // Lookup recommendation catalog: try canonical dimension_code first, fallback to alias
            $recommendation = RecommendationCatalog::where('focus_area_code', $focusAreaCode)
                ->where('dimension_code', $dimensionCode)
                ->where('gap_type', $gapType)
                ->first();

            if (!$recommendation) {
                $recommendation = RecommendationCatalog::where('focus_area_code', $focusAreaCode)
                    ->where('dimension_alias', $dimensionAlias)
                    ->where('gap_type', $gapType)
                    ->first();
            }

            if ($recommendation) {
                $recommendations[] = [
                    'dimension_code' => $dimensionCode,
                    'dimension_alias' => $dimensionAlias,
                    'gap_type' => $gapType,
                    'short_term_fix' => $recommendation->short_term_fix,
                    'near_term_plan' => $recommendation->near_term_plan,
                    'long_term_proof_builder' => $recommendation->long_term_proof_builder,
                    'suggested_certifications' => $recommendation->suggested_certifications,
                    'agilemania_mapping' => $recommendation->agilemania_mapping,
                    'mentoring_option' => $recommendation->mentoring_option,
                    'content_portfolio_idea' => $recommendation->content_portfolio_idea,
                ];
            } else {
                Log::info('No recommendation found', [
                    'focus_area_code' => $focusAreaCode,
                    'dimension_alias' => $dimensionAlias,
                    'gap_type' => $gapType,
                ]);
            }
        }

        Log::info('Recommendations resolved', [
            'focus_area_code' => $focusAreaCode,
            'gaps_count' => count($gaps),
            'recommendations_found' => count($recommendations),
        ]);

        return $recommendations;
    }

    /**
     * Get the alias prefix for a focus area code.
     * e.g., PRODUCT_MANAGEMENT → 'PM' (from alias entries like PM-D01)
     */
    private function getAliasPrefix(string $focusAreaCode): ?string
    {
        $firstAlias = FocusAreaDimensionAliasMap::where('focus_area_code', $focusAreaCode)
            ->first();

        if (!$firstAlias) {
            return null;
        }

        // Extract prefix from dimension_alias (e.g., PM-D01 → PM)
        $parts = explode('-D', $firstAlias->dimension_alias);

        return $parts[0] ?? null;
    }

    /**
     * Extract the numeric suffix from a dimension code.
     * e.g., PRO-D06 → 6, AGI-D12 → 12, EM-D01 → 1
     */
    private function extractSuffixNumber(string $dimensionCode): ?int
    {
        if (preg_match('/D(\d+)$/', $dimensionCode, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }
}
