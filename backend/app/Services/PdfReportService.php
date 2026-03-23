<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;

class PdfReportService
{
    /**
     * Generate a PDF from report data.
     *
     * @param string $reportType SKILL_GAP, CV_OPT, or LINKEDIN_OPT
     * @param array $reportData The report content from ReportingEngineService
     * @return \Barryvdh\DomPDF\PDF
     */
    public function generatePdf(string $reportType, array $reportData): \Barryvdh\DomPDF\PDF
    {
        $template = match ($reportType) {
            'SKILL_GAP' => 'reports.skill-gap',
            'CV_OPT' => 'reports.cv-optimized',
            'LINKEDIN_OPT' => 'reports.linkedin-plan',
            default => throw new \InvalidArgumentException("Unknown report type: {$reportType}"),
        };

        return Pdf::loadView($template, ['report' => $reportData])
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'sans-serif',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
            ]);
    }
}
