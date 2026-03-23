<?php

namespace App\DTOs;

use App\Models\Document;
use App\Models\FocusArea;
use App\Models\JdCluster;
use App\Models\LinkedinSnapshot;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Immutable DTO that bundles all inputs needed by both Prompt A and Prompt B.
 * Built once by EvaluationContextBuilder, then threaded through the pipeline.
 */
class EvaluationContext
{
    public function __construct(
        public readonly User $user,
        public readonly string $cvText,
        public readonly LinkedinSnapshot $linkedinSnapshot,
        public readonly string $linkedinText,
        public readonly string $focusAreaCode,
        public readonly string $targetRole,
        public readonly string $targetCountry,
        public readonly FocusArea $focusArea,
        public readonly Collection $dimensionMatrix,
        public readonly Collection $evidenceRubric,
        public readonly Collection $riskRules,
        public readonly Collection $jdWeights,
        public readonly ?JdCluster $jdCluster,
        public readonly ?Document $cvDocument,
        public readonly string $inputHash,
        public readonly string $evalPromptVersion,
        public readonly string $rptPromptVersion,
    ) {}

    /**
     * Expected number of dimensions for validation.
     */
    public function expectedDimensionCount(): int
    {
        return $this->dimensionMatrix->count();
    }

    /**
     * Return the intelligence array in the format expected by PromptBuilderService.
     */
    public function toIntelligenceArray(): array
    {
        return [
            'focus_area' => $this->focusArea,
            'dimension_matrix' => $this->dimensionMatrix,
            'evidence_rubric' => $this->evidenceRubric,
            'risk_rules' => $this->riskRules,
            'jd_weights' => $this->jdWeights,
            'jd_cluster' => $this->jdCluster,
        ];
    }
}
