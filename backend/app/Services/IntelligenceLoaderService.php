<?php

namespace App\Services;

use App\Models\Dimension;
use App\Models\EvidenceRubric;
use App\Models\FocusArea;
use App\Models\FocusAreaDimension;
use App\Models\JdCluster;
use App\Models\JdDimensionWeight;
use App\Models\RiskLayerRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class IntelligenceLoaderService
{
    /**
     * Load all intelligence data for a given focus area and optional country.
     *
     * @return array{
     *   focus_area: FocusArea,
     *   dimension_matrix: Collection,
     *   evidence_rubric: Collection,
     *   risk_rules: Collection,
     *   jd_weights: Collection,
     *   jd_cluster: ?JdCluster
     * }
     */
    public function loadForFocusArea(string $focusAreaCode, ?string $targetCountry = null): array
    {
        $focusArea = FocusArea::where('code', $focusAreaCode)
            ->orWhere('name', $focusAreaCode)
            ->firstOrFail();

        $dimensionMatrix = $this->getDimensionMatrix($focusArea->id);
        $evidenceRubric = $this->getEvidenceRubric($focusArea->id);
        $riskRules = $this->getRiskRules();
        [$jdWeights, $jdCluster] = $this->getJdWeights($focusArea->id, $targetCountry);

        Log::info('Intelligence loaded', [
            'focus_area' => $focusAreaCode,
            'dimensions' => $dimensionMatrix->count(),
            'rubric_entries' => $evidenceRubric->count(),
            'risk_rules' => $riskRules->count(),
            'jd_weights' => $jdWeights->count(),
        ]);

        return [
            'focus_area' => $focusArea,
            'dimension_matrix' => $dimensionMatrix,
            'evidence_rubric' => $evidenceRubric,
            'risk_rules' => $riskRules,
            'jd_weights' => $jdWeights,
            'jd_cluster' => $jdCluster,
        ];
    }

    /**
     * Get dimension matrix rows for a focus area with dimension details.
     */
    public function getDimensionMatrix(int $focusAreaId): Collection
    {
        return FocusAreaDimension::where('focus_area_id', $focusAreaId)
            ->with('dimension')
            ->get()
            ->map(function (FocusAreaDimension $fad) {
                return [
                    'dimension_id' => $fad->dimension_id,
                    'dimension_code' => $fad->dimension->code,
                    'dimension_name' => $fad->dimension->name,
                    'ats_skills_area' => $fad->ats_skills_area,
                    'value_text' => $fad->value_text,
                    'evidence_expected' => $fad->evidence_expected,
                    'frameworks' => $fad->frameworks,
                    'ats_weight' => $fad->ats_weight,
                    'capability_weight' => $fad->capability_weight,
                    'ai_relevance_weight' => $fad->ai_relevance_weight,
                    'seniority_signal' => $fad->seniority_signal,
                    'must_have' => $fad->must_have,
                    'industry_sensitivity' => $fad->industry_sensitivity,
                ];
            });
    }

    /**
     * Get evidence rubric rows for a focus area.
     */
    public function getEvidenceRubric(int $focusAreaId): Collection
    {
        return EvidenceRubric::where('focus_area_id', $focusAreaId)
            ->get()
            ->map(function (EvidenceRubric $rubric) {
                return [
                    'dimension_id' => $rubric->dimension_id,
                    'level0_absent' => $rubric->level0_absent,
                    'level1_keyword_only' => $rubric->level1_keyword_only,
                    'level2_responsibility' => $rubric->level2_responsibility,
                    'level3_outcome_metric' => $rubric->level3_outcome_metric,
                    'level4_ownership_tradeoff_metric' => $rubric->level4_ownership_tradeoff_metric,
                    'seniority_band_hint' => $rubric->seniority_band_hint,
                    'scoring_notes' => $rubric->scoring_notes,
                ];
            });
    }

    /**
     * Get all global risk layer rules.
     */
    public function getRiskRules(): Collection
    {
        return RiskLayerRule::all()->map(function (RiskLayerRule $rule) {
            return [
                'risk_type' => $rule->risk_type,
                'trigger_condition' => $rule->trigger_condition,
                'severity' => $rule->severity,
                'detection_hint' => $rule->detection_hint,
                'recommendation_type' => $rule->recommendation_type,
            ];
        });
    }

    /**
     * Get JD dimension weights for a focus area and country.
     * Uses the latest jd_cluster (by run_week) for the focus_area + country.
     *
     * @return array{0: Collection, 1: ?JdCluster}
     */
    public function getJdWeights(int $focusAreaId, ?string $targetCountry): array
    {
        if (!$targetCountry) {
            return [collect(), null];
        }

        $jdCluster = JdCluster::where('focus_area_id', $focusAreaId)
            ->where('country', $targetCountry)
            ->orderByDesc('run_week')
            ->first();

        if (!$jdCluster) {
            Log::info('No JD cluster found', [
                'focus_area_id' => $focusAreaId,
                'country' => $targetCountry,
            ]);
            return [collect(), null];
        }

        $weights = JdDimensionWeight::where('jd_cluster_id', $jdCluster->id)
            ->with('dimension')
            ->get()
            ->map(function (JdDimensionWeight $w) {
                return [
                    'dimension_id' => $w->dimension_id,
                    'dimension_code' => $w->dimension->code,
                    'jd_weight' => $w->jd_weight,
                    'required_level' => $w->required_level,
                    'must_have' => $w->must_have,
                    'frequency_score' => $w->frequency_score,
                ];
            });

        return [$weights, $jdCluster];
    }
}
