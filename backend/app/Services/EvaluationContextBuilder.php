<?php

namespace App\Services;

use App\DTOs\EvaluationContext;
use App\Models\Document;
use App\Models\LinkedinSnapshot;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Consolidates Steps 0-2 of the evaluation pipeline into a single
 * EvaluationContext DTO, so both Prompt A and Prompt B can share inputs.
 */
class EvaluationContextBuilder
{
    public function __construct(
        private IntelligenceLoaderService $intelligenceLoader,
        private OpenAiParserService $parserService,
        private CacheService $cacheService,
        private PromptService $promptService,
    ) {}

    /**
     * Build the full evaluation context for a user.
     *
     * Performs: profile validation, CV extraction, LinkedIn snapshot,
     * intelligence loading, and cache hash computation.
     */
    public function build(User $user): EvaluationContext
    {
        $profile = $user->profile;

        if (!$profile || $profile->status !== 'confirmed') {
            throw new \RuntimeException('User profile must be confirmed before evaluation.');
        }

        // --- Step 0: Normalize inputs ---
        $cvText = $this->extractAndStoreDocument($user, $profile);
        $linkedinSnapshot = $this->createLinkedinSnapshot($user, $profile, $cvText);
        $linkedinText = EvaluationEngineService::buildLinkedinText($linkedinSnapshot);

        $focusAreaCode = $profile->focus_area;
        $targetRole = $profile->target_role;
        $targetCountry = $profile->location;

        // Get active prompt versions for cache key
        $evalVersion = $this->promptService->getActiveVersion('EVALUATION');
        $rptVersion = $this->promptService->getActiveVersion('REPORTING');

        // Compute input hash for caching (includes prompt versions)
        $inputHash = $this->cacheService->computeInputHash(
            $cvText,
            $linkedinSnapshot->sha256,
            $focusAreaCode,
            $targetRole,
            $targetCountry,
            $evalVersion . '|' . $rptVersion
        );

        // --- Step 2: Load intelligence from DB ---
        $intelligence = $this->intelligenceLoader->loadForFocusArea(
            $focusAreaCode,
            $targetCountry
        );

        // Get the CV document record
        $cvDocument = Document::where('user_id', $user->id)
            ->where('doc_type', 'CV')
            ->latest()
            ->first();

        Log::info('EvaluationContext built', [
            'user_id' => $user->id,
            'focus_area' => $focusAreaCode,
            'dimensions' => $intelligence['dimension_matrix']->count(),
            'input_hash' => substr($inputHash, 0, 12) . '...',
        ]);

        return new EvaluationContext(
            user: $user,
            cvText: $cvText,
            linkedinSnapshot: $linkedinSnapshot,
            linkedinText: $linkedinText,
            focusAreaCode: $focusAreaCode,
            targetRole: $targetRole,
            targetCountry: $targetCountry,
            focusArea: $intelligence['focus_area'],
            dimensionMatrix: $intelligence['dimension_matrix'],
            evidenceRubric: $intelligence['evidence_rubric'],
            riskRules: $intelligence['risk_rules'],
            jdWeights: $intelligence['jd_weights'],
            jdCluster: $intelligence['jd_cluster'],
            cvDocument: $cvDocument,
            inputHash: $inputHash,
            evalPromptVersion: $evalVersion,
            rptPromptVersion: $rptVersion,
        );
    }

    /**
     * Extract CV text from file and store in documents table.
     */
    private function extractAndStoreDocument(User $user, $profile): string
    {
        $cvPath = storage_path('app/' . $profile->cv_path);

        if (!file_exists($cvPath)) {
            throw new \RuntimeException('CV file not found: ' . $profile->cv_path);
        }

        $cvText = $this->parserService->extractCvText($cvPath);

        if (empty(trim($cvText))) {
            throw new \RuntimeException('Could not extract text from CV file.');
        }

        $sha256 = hash('sha256', $cvText);

        Document::updateOrCreate(
            [
                'user_id' => $user->id,
                'sha256' => $sha256,
            ],
            [
                'doc_type' => 'CV',
                'file_name' => basename($cvPath),
                'storage_uri' => $profile->cv_path,
                'mime_type' => mime_content_type($cvPath),
                'text_extracted' => $cvText,
                'extracted_at' => now(),
            ]
        );

        return $cvText;
    }

    /**
     * Create a LinkedIn snapshot enriched from CV and profile data.
     *
     * Populates headline, about, experience, and skills so the AI prompt
     * can assign linkedin_data_status = "OK" and generate full LinkedIn
     * optimization content.
     */
    private function createLinkedinSnapshot(User $user, $profile, string $cvText): LinkedinSnapshot
    {
        // Build a professional summary for the "about" field
        $aboutParts = [];
        if ($profile->parsed_job_title) {
            $aboutParts[] = $profile->parsed_job_title;
        }
        if ($profile->parsed_experience_years) {
            $aboutParts[] = "{$profile->parsed_experience_years} years of professional experience";
        }
        if ($profile->parsed_qualification) {
            $qual = $profile->parsed_qualification;
            if ($profile->parsed_institute) {
                $qual .= ' from ' . $profile->parsed_institute;
            }
            $aboutParts[] = $qual;
        }
        if ($profile->target_role) {
            $aboutParts[] = 'Targeting: ' . $profile->target_role;
        }
        if ($profile->focus_area) {
            $aboutParts[] = 'Focus area: ' . $profile->focus_area;
        }
        if ($profile->location) {
            $aboutParts[] = 'Location: ' . $profile->location;
        }
        $about = !empty($aboutParts) ? implode('. ', $aboutParts) . '.' : null;

        // Build a concise experience summary from profile fields
        // (full CV text is already sent separately via {{cv_text}} in the prompt)
        $expParts = [];
        if ($profile->parsed_job_title) {
            $expParts[] = "Current role: {$profile->parsed_job_title}";
        }
        if ($profile->parsed_experience_years) {
            $expParts[] = "{$profile->parsed_experience_years} years of professional experience";
        }
        if ($profile->parsed_qualification) {
            $edu = $profile->parsed_qualification;
            if ($profile->parsed_institute) {
                $edu .= ' from ' . $profile->parsed_institute;
            }
            $expParts[] = "Education: {$edu}";
        }
        if ($profile->linkedin_url) {
            $expParts[] = "LinkedIn: {$profile->linkedin_url}";
        }
        $experience = !empty($expParts) ? implode('. ', $expParts) . '.' : null;

        // Build skills from certifications and focus area
        $skillParts = [];
        $certs = $profile->parsed_certifications;
        if (is_array($certs) && !empty($certs)) {
            $skillParts = array_merge($skillParts, $certs);
        }
        if ($profile->focus_area) {
            $skillParts[] = $profile->focus_area;
        }
        $skills = !empty($skillParts) ? implode(', ', $skillParts) : null;

        $snapshotData = [
            'headline' => $profile->parsed_job_title,
            'about' => $about,
            'experience' => $experience,
            'skills' => $skills,
        ];

        $snapshotJson = json_encode($snapshotData);
        $sha256 = hash('sha256', $snapshotJson);

        return LinkedinSnapshot::updateOrCreate(
            [
                'user_id' => $user->id,
                'sha256' => $sha256,
            ],
            [
                'source' => 'MANUAL',
                'headline' => $snapshotData['headline'],
                'about' => $snapshotData['about'],
                'experience' => $snapshotData['experience'],
                'skills' => $snapshotData['skills'],
                'raw_json' => $snapshotData,
                'captured_at' => now(),
            ]
        );
    }
}
