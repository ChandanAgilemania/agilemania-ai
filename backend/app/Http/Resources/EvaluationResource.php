<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'focus_area_id' => $this->focus_area_id,
            'target_role' => $this->target_role,
            'target_country' => $this->target_country,
            'scores' => [
                'rri' => (float) $this->rri,
                'rri_adjusted' => (float) $this->rri_adjusted,
                'ats_score' => (float) $this->ats_score,
                'evidence_score' => (float) $this->evidence_score,
                'framework_score' => (float) $this->framework_score,
                'ai_index' => (float) $this->ai_index,
                'market_fit' => (float) $this->market_fit,
            ],
            'detected_level' => $this->detected_level,
            'target_level' => $this->target_level,
            'confidence' => $this->confidence,
            'candidate_fact_pack' => $this->candidate_fact_pack,
            'risk_flags' => $this->risk_flags,
            'dimension_scores' => EvaluationDimensionResource::collection(
                $this->whenLoaded('evaluationDimensions')
            ),
            'reports_count' => $this->whenLoaded('reports', fn () => $this->reports->count()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
