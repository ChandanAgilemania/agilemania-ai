<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use Smalot\PdfParser\Parser as PdfParser;

class OpenAiParserService
{
    /**
     * Parse a CV file and LinkedIn URL using OpenAI GPT-4o.
     *
     * @param string $cvFilePath Absolute path to the CV file
     * @param string $linkedinUrl LinkedIn profile URL
     * @return array Parsed profile data
     */
    public function parseProfile(string $cvFilePath, string $linkedinUrl): array
    {
        $cvText = $this->extractCvText($cvFilePath);

        if (empty(trim($cvText))) {
            Log::warning('CV text extraction returned empty content', ['path' => $cvFilePath]);
            return $this->getEmptyResult();
        }

        $prompt = $this->buildPrompt($cvText, $linkedinUrl);

        try {
            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o',
                'messages' => [
                    ['role' => 'system', 'content' => $this->getSystemPrompt()],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'response_format' => ['type' => 'json_object'],
                'temperature' => 0.1,
                'max_tokens' => 2000,
            ]);

            $content = $response->choices[0]->message->content;
            $parsed = json_decode($content, true);

            if (!is_array($parsed)) {
                Log::error('OpenAI returned non-JSON response', ['content' => $content]);
                return $this->getEmptyResult();
            }

            return $this->normalizeResult($parsed);
        } catch (\Exception $e) {
            Log::error('OpenAI API call failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Extract text content from CV file (PDF or DOCX).
     */
    public function extractCvText(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($extension) {
            'pdf' => $this->extractFromPdf($filePath),
            'docx' => $this->extractFromDocx($filePath),
            'doc' => $this->extractFromDocx($filePath),
            default => '',
        };
    }

    private function extractFromPdf(string $filePath): string
    {
        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($filePath);
            return $pdf->getText();
        } catch (\Exception $e) {
            Log::error('PDF parsing failed', ['error' => $e->getMessage(), 'file' => $filePath]);
            return '';
        }
    }

    private function extractFromDocx(string $filePath): string
    {
        try {
            $phpWord = WordIOFactory::load($filePath);
            $text = '';

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if (method_exists($element, 'getText')) {
                        $text .= $element->getText() . "\n";
                    } elseif (method_exists($element, 'getElements')) {
                        foreach ($element->getElements() as $childElement) {
                            if (method_exists($childElement, 'getText')) {
                                $text .= $childElement->getText() . "\n";
                            }
                        }
                    }
                }
            }

            return $text;
        } catch (\Exception $e) {
            Log::error('DOCX parsing failed', ['error' => $e->getMessage(), 'file' => $filePath]);
            return '';
        }
    }

    private function getSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a professional CV/resume parser. Your task is to extract structured information from the provided CV text and LinkedIn profile URL.

You MUST respond with a valid JSON object containing exactly these fields:
- "name": Full name of the person (string)
- "age": Estimated age or age range if determinable, otherwise null (string or null)
- "phone": Phone number if found (string or null)
- "email": Email address if found (string or null)
- "experience_years": Total years of professional experience as a number (integer or null)
- "highest_qualification": Highest educational qualification, e.g. "MBA", "B.Tech", "PhD" (string or null)
- "institute_name": Name of the institute for the highest qualification (string or null)
- "current_job_title": Current or most recent job title (string or null)
- "certifications": Array of certification names (array of strings, empty array if none found)
- "mobile_country_code": The international dialing code for the phone number if determinable (e.g., "+91", "+1", "+44"), otherwise null

Be accurate and extract only information that is clearly present in the CV. Do not fabricate or guess information. If a field cannot be determined from the CV, set it to null.
PROMPT;
    }

    private function buildPrompt(string $cvText, string $linkedinUrl): string
    {
        // Truncate CV text if too long to stay within token limits
        $maxLength = 15000;
        if (strlen($cvText) > $maxLength) {
            $cvText = substr($cvText, 0, $maxLength) . "\n\n[CV text truncated due to length]";
        }

        return <<<PROMPT
Please parse the following CV/resume and extract the requested information.

LinkedIn Profile URL: {$linkedinUrl}

--- CV Content Start ---
{$cvText}
--- CV Content End ---

Extract the information and respond with a JSON object.
PROMPT;
    }

    private function normalizeResult(array $parsed): array
    {
        return [
            'name' => $parsed['name'] ?? null,
            'age' => $parsed['age'] ?? null,
            'phone' => $parsed['phone'] ?? null,
            'mobile_country_code' => $parsed['mobile_country_code'] ?? null,
            'email' => $parsed['email'] ?? null,
            'experience_years' => isset($parsed['experience_years']) ? (int) $parsed['experience_years'] : null,
            'highest_qualification' => $parsed['highest_qualification'] ?? null,
            'institute_name' => $parsed['institute_name'] ?? null,
            'current_job_title' => $parsed['current_job_title'] ?? null,
            'certifications' => $parsed['certifications'] ?? [],
        ];
    }

    private function getEmptyResult(): array
    {
        return [
            'name' => null,
            'age' => null,
            'phone' => null,
            'mobile_country_code' => null,
            'email' => null,
            'experience_years' => null,
            'highest_qualification' => null,
            'institute_name' => null,
            'current_job_title' => null,
            'certifications' => [],
        ];
    }
}
