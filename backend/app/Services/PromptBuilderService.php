<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class PromptBuilderService
{
    private const MAX_CV_TEXT_LENGTH = 15000;

    public function __construct(
        private PromptService $promptService,
    ) {}

    /**
     * Build the Evaluation Engine prompt (Prompt A) from DB template.
     *
     * @return array{system: string, user: string, model_name: string, temperature: float, version: string}
     */
    public function buildEvaluationPrompt(
        string $cvText,
        string $linkedinSnapshot,
        array $intelligence,
        string $focusAreaCode,
        string $targetRole,
        string $targetCountry,
        ?string $jobDescriptionText = null
    ): array {
        // Truncate CV text if too long
        if (strlen($cvText) > self::MAX_CV_TEXT_LENGTH) {
            $cvText = substr($cvText, 0, self::MAX_CV_TEXT_LENGTH) . "\n\n[CV text truncated due to length]";
        }

        // Load prompt template from DB
        $focusAreaId = $intelligence['focus_area']->id ?? null;
        $prompt = $this->promptService->loadPrompt('EVALUATION', $focusAreaId);

        // Prepare placeholder values
        $placeholders = [
            'focus_area_code' => $focusAreaCode,
            'target_role' => $targetRole,
            'target_country' => $targetCountry,
            'cv_text' => $cvText,
            'linkedin_snapshot' => $linkedinSnapshot,
            'matrix_rows_json' => $this->formatDimensionMatrix($intelligence['dimension_matrix']),
            'evidence_rubric_json' => $this->formatEvidenceRubric($intelligence['evidence_rubric']),
            'jd_weights_json' => $this->formatJdWeights($intelligence['jd_weights']),
            'risk_rules_json' => $this->formatRiskRules($intelligence['risk_rules']),
        ];

        // Hydrate the user section with placeholder values
        $hydratedUser = $this->promptService->hydrate($prompt['user'], $placeholders);

        return [
            'system' => $prompt['system'],
            'user' => $hydratedUser,
            'model_name' => $prompt['model_name'],
            'temperature' => $prompt['temperature'],
            'version' => $prompt['version'],
        ];
    }

    /**
     * Build the Reporting Engine prompt (Prompt B) from DB template.
     *
     * @return array{system: string, user: string, model_name: string, temperature: float, version: string}
     */
    public function buildReportPrompt(
        array $evaluationJson,
        array $recommendationRows,
        ?string $cvTextOriginal = null,
        ?string $linkedinSnapshot = null,
        ?string $cvFormatRules = null
    ): array {
        // Load prompt template from DB
        $prompt = $this->promptService->loadPrompt('REPORTING');

        // Prepare placeholder values
        $placeholders = [
            'evaluation_json' => json_encode($evaluationJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'resolved_recommendations_json' => json_encode($recommendationRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'cv_text_original' => $cvTextOriginal ?? '',
            'linkedin_snapshot' => $linkedinSnapshot ?? '',
            'cv_format_rules' => $cvFormatRules ?: $this->getDefaultCvFormatRules(),
        ];

        // Hydrate the user section with placeholder values
        $hydratedUser = $this->promptService->hydrate($prompt['user'], $placeholders);

        return [
            'system' => $prompt['system'],
            'user' => $hydratedUser,
            'model_name' => $prompt['model_name'],
            'temperature' => $prompt['temperature'],
            'version' => $prompt['version'],
        ];
    }

    /**
     * Build the Career Narrative Builder prompt from DB template.
     *
     * @return array{system: string, user: string, model_name: string, temperature: float, version: string}
     */
    public function buildNarrativePrompt(
        string $focusAreaCode,
        string $targetRole,
        string $cvTextOriginal,
        string $linkedinSnapshot,
        array $evaluationJson,
        string $careerGoal = '',
        string $topAchievements = '',
        string $workPreference = '',
        string $workAvoidance = '',
        string $targetCompanyType = ''
    ): array {
        // Truncate CV text if too long
        if (strlen($cvTextOriginal) > self::MAX_CV_TEXT_LENGTH) {
            $cvTextOriginal = substr($cvTextOriginal, 0, self::MAX_CV_TEXT_LENGTH) . "\n\n[CV text truncated due to length]";
        }

        // Load prompt template from DB
        $prompt = $this->promptService->loadPrompt('CAREER_NARRATIVE_BUILDER');

        // Prepare placeholder values
        $placeholders = [
            'focus_area_code' => $focusAreaCode,
            'target_role' => $targetRole,
            'cv_text_original' => $cvTextOriginal,
            'linkedin_snapshot' => $linkedinSnapshot,
            'evaluation_json' => json_encode($evaluationJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'career_goal' => $careerGoal ?: '(not provided)',
            'top_achievements' => $topAchievements ?: '(not provided)',
            'work_preference' => $workPreference ?: '(not provided)',
            'work_avoidance' => $workAvoidance ?: '(not provided)',
            'target_company_type' => $targetCompanyType ?: '(not provided)',
        ];

        // Hydrate the user section with placeholder values
        $hydratedUser = $this->promptService->hydrate($prompt['user'], $placeholders);

        return [
            'system' => $prompt['system'],
            'user' => $hydratedUser,
            'model_name' => $prompt['model_name'],
            'temperature' => $prompt['temperature'],
            'version' => $prompt['version'],
        ];
    }

    /**
     * Format the dimension matrix rows as text for the prompt.
     */
    public function formatDimensionMatrix(Collection $matrix): string
    {
        if ($matrix->isEmpty()) {
            return '(No dimension matrix available)';
        }

        $lines = [];
        foreach ($matrix as $row) {
            $lines[] = json_encode($row, JSON_UNESCAPED_SLASHES);
        }

        return implode("\n", $lines);
    }

    /**
     * Format JD weights as text for the prompt.
     */
    public function formatJdWeights(Collection $weights): string
    {
        if ($weights->isEmpty()) {
            return '(No JD intelligence weights available for this focus area/country)';
        }

        $lines = [];
        foreach ($weights as $w) {
            $lines[] = json_encode($w, JSON_UNESCAPED_SLASHES);
        }

        return implode("\n", $lines);
    }

    /**
     * Format evidence rubric as text for the prompt.
     */
    public function formatEvidenceRubric(Collection $rubric): string
    {
        if ($rubric->isEmpty()) {
            return '(No evidence rubric available)';
        }

        $lines = [];
        foreach ($rubric as $r) {
            $lines[] = json_encode($r, JSON_UNESCAPED_SLASHES);
        }

        return implode("\n", $lines);
    }

    /**
     * Format risk rules as text for the prompt.
     */
    public function formatRiskRules(Collection $rules): string
    {
        if ($rules->isEmpty()) {
            return '(No risk rules defined)';
        }

        $lines = [];
        foreach ($rules as $r) {
            $lines[] = json_encode($r, JSON_UNESCAPED_SLASHES);
        }

        return implode("\n", $lines);
    }

    /**
     * Build the CV Generation Engine prompt from DB template.
     *
     * @return array{system: string, user: string, model_name: string, temperature: float, version: string}
     */
    public function buildCvGenerationPrompt(
        string $focusAreaCode,
        string $targetRole,
        string $cvTextOriginal,
        string $linkedinSnapshot,
        array $evaluationJson,
        array $recommendationRows,
        string $focusAreaSkills
    ): array {
        // Truncate CV text if too long
        if (strlen($cvTextOriginal) > self::MAX_CV_TEXT_LENGTH) {
            $cvTextOriginal = substr($cvTextOriginal, 0, self::MAX_CV_TEXT_LENGTH) . "\n\n[CV text truncated due to length]";
        }

        // Load prompt template from DB
        $prompt = $this->promptService->loadPrompt('CV_GENERATION');

        // Prepare placeholder values
        $placeholders = [
            'focus_area_code' => $focusAreaCode,
            'target_role' => $targetRole,
            'cv_text_original' => $cvTextOriginal,
            'linkedin_snapshot' => $linkedinSnapshot,
            'evaluation_json' => json_encode($evaluationJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'resolved_recommendations_json' => json_encode($recommendationRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'focus_area_skills' => $focusAreaSkills,
        ];

        // Hydrate the user section with placeholder values
        $hydratedUser = $this->promptService->hydrate($prompt['user'], $placeholders);

        return [
            'system' => $prompt['system'],
            'user' => $hydratedUser,
            'model_name' => $prompt['model_name'],
            'temperature' => $prompt['temperature'],
            'version' => $prompt['version'],
        ];
    }

    /**
     * Default Authority CV formatting rules.
     */
    public function getDefaultCvFormatRules(): string
    {
        return <<<'RULES'
[Header]
Name | City | Email | Phone
LinkedIn | Portfolio

[Professional Summary]
3-4 lines impact-based

[Core Competencies]
Grouped by domain

[Professional Experience]
Company | Role | Date
Impact bullets using X-Y-Z formula (Accomplished X, measured by Y, by doing Z)

[Certifications & Education]

[Links]
RULES;
    }
}
