<?php

namespace App\Services;

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Font;

class DocxReportService
{
    /**
     * Generate a DOCX file from CV variant text.
     *
     * Parses plain text with "[Section]" headers and "- bullet" points
     * into a formatted Word document.
     *
     * @return string Path to the generated temp file
     */
    public function generateCvDocx(string $cvText, string $variantLabel = 'ATS'): string
    {
        $phpWord = new PhpWord();

        // Set default font
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);

        // Define styles
        $phpWord->addTitleStyle(1, [
            'size' => 16,
            'bold' => true,
            'color' => '2B3674',
        ], [
            'alignment' => Jc::START,
            'spaceAfter' => 120,
            'spaceBefore' => 240,
        ]);

        $phpWord->addTitleStyle(2, [
            'size' => 13,
            'bold' => true,
            'color' => '4A5568',
        ], [
            'alignment' => Jc::START,
            'spaceAfter' => 80,
            'spaceBefore' => 200,
            'borderBottomSize' => 6,
            'borderBottomColor' => 'E2E8F0',
        ]);

        $phpWord->addTitleStyle(3, [
            'size' => 11,
            'bold' => true,
            'color' => '4A5568',
        ], [
            'alignment' => Jc::START,
            'spaceAfter' => 60,
            'spaceBefore' => 160,
        ]);

        // Create section with margins
        $section = $phpWord->addSection([
            'marginTop' => 720,    // 0.5 inch
            'marginBottom' => 720,
            'marginLeft' => 1080,  // 0.75 inch
            'marginRight' => 1080,
        ]);

        // Parse and render the CV text
        $this->parseCvText($section, $cvText);

        // Save to temp file
        $tempPath = tempnam(sys_get_temp_dir(), 'cv_') . '.docx';
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * Parse CV text and add to the Word document section.
     *
     * Recognises these patterns:
     *   [SECTION HEADING] or ALL CAPS LINE → Title level 1
     *   ## Heading               → Title level 2
     *   ### Sub-heading           → Title level 3
     *   - bullet text            → Bulleted list item
     *   * bullet text            → Bulleted list item
     *   Anything else            → Normal paragraph
     */
    private function parseCvText($section, string $text): void
    {
        $lines = explode("\n", $text);
        $lineCount = count($lines);

        for ($i = 0; $i < $lineCount; $i++) {
            $line = $lines[$i];
            $trimmed = trim($line);

            // Skip empty lines
            if ($trimmed === '') {
                continue;
            }

            // Pattern: [SECTION HEADING]
            if (preg_match('/^\[(.+)\]$/', $trimmed, $matches)) {
                $section->addTitle(trim($matches[1]), 1);
                continue;
            }

            // Pattern: ALL CAPS line (likely a section heading, min 3 chars)
            if (
                strlen($trimmed) >= 3
                && $trimmed === mb_strtoupper($trimmed)
                && preg_match('/^[A-Z][A-Z\s&\/\-,]+$/', $trimmed)
            ) {
                $section->addTitle($trimmed, 1);
                continue;
            }

            // Pattern: ## Heading
            if (preg_match('/^##\s+(.+)$/', $trimmed, $matches)) {
                $section->addTitle(trim($matches[1]), 2);
                continue;
            }

            // Pattern: ### Sub-heading
            if (preg_match('/^###\s+(.+)$/', $trimmed, $matches)) {
                $section->addTitle(trim($matches[1]), 3);
                continue;
            }

            // Pattern: - bullet or * bullet
            if (preg_match('/^[\-\*]\s+(.+)$/', $trimmed, $matches)) {
                $section->addListItem(trim($matches[1]), 0, null, null, [
                    'size' => 11,
                    'color' => '4A5568',
                ]);
                continue;
            }

            // Pattern: Bold label: value  (e.g., "Email: john@example.com")
            if (preg_match('/^([A-Za-z\s]+):\s+(.+)$/', $trimmed, $matches) && strlen($matches[1]) < 30) {
                $textRun = $section->addTextRun([
                    'spaceAfter' => 40,
                ]);
                $textRun->addText($matches[1] . ': ', ['bold' => true, 'size' => 11, 'color' => '2B3674']);
                $textRun->addText($matches[2], ['size' => 11, 'color' => '4A5568']);
                continue;
            }

            // Default: normal paragraph
            $section->addText($trimmed, [
                'size' => 11,
                'color' => '4A5568',
            ], [
                'spaceAfter' => 60,
                'lineHeight' => 1.15,
            ]);
        }
    }
}
