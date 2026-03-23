<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationDimensionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dimension_id' => $this->dimension_id,
            'dimension_code' => $this->whenLoaded('dimension', fn () => $this->dimension->code),
            'dimension_name' => $this->whenLoaded('dimension', fn () => $this->dimension->name),
            'ats_match_cv' => $this->ats_match_cv,
            'ats_match_li' => $this->ats_match_li,
            'evidence_cv' => $this->evidence_cv,
            'evidence_li' => $this->evidence_li,
            'fw_listed' => $this->fw_listed,
            'fw_applied' => $this->fw_applied,
            'value_signal' => $this->value_signal,
            'jd_weight' => $this->jd_weight,
            'required_level' => $this->required_level,
            'must_have' => $this->must_have,
            'final_dimension_score' => (float) $this->final_dimension_score,
            'gap_type' => $this->gap_type,
            'rec_short' => $this->rec_short,
            'rec_near' => $this->rec_near,
            'rec_long' => $this->rec_long,
        ];
    }
}
