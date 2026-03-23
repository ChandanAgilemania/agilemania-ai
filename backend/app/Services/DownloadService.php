<?php

namespace App\Services;

use App\Models\User;

class DownloadService
{
    public function __construct(
        private ReportingEngineService $reportingEngine,
        private PdfReportService $pdfReportService,
        private DocxReportService $docxReportService,
        private CreditService $creditService,
    ) {}

    /**
     * Handle report download with credit deduction.
     *
     * @return array{type: string, pdf?: \Barryvdh\DomPDF\PDF, path?: string, filename?: string, data?: array}
     */
    public function download(User $user, int $evaluationId, string $reportType, string $format = 'pdf'): array
    {
        // Deduct 1 credit
        $this->creditService->deduct($user, 1, "{$reportType} report download ({$format})");

        // Fetch the full report
        $reportData = $this->reportingEngine->getReportForDownload($evaluationId, $reportType);

        if (!$reportData) {
            throw new \RuntimeException('Report not found. Please run an evaluation first.');
        }

        $typeSlug = strtolower(str_replace('_', '-', $reportType));

        if ($format === 'pdf') {
            $filename = "agilemania-{$typeSlug}-report-{$evaluationId}.pdf";

            return [
                'type' => 'pdf',
                'pdf' => $this->pdfReportService->generatePdf($reportType, $reportData),
                'filename' => $filename,
            ];
        }

        if ($format === 'docx') {
            return $this->handleDocxDownload($reportData, $reportType, $evaluationId, $typeSlug);
        }

        return [
            'type' => 'json',
            'data' => $reportData,
        ];
    }

    /**
     * Generate a DOCX download for CV_OPT report type.
     */
    private function handleDocxDownload(array $reportData, string $reportType, int $evaluationId, string $typeSlug): array
    {
        if ($reportType !== 'CV_OPT') {
            throw new \RuntimeException('DOCX download is only available for CV Optimization reports.');
        }

        // Prefer PREMIUM_AUTHORITY variant, fallback to ATS
        $cvText = null;
        $variantLabel = 'ATS';

        foreach ($reportData['cv_variants'] ?? [] as $variant) {
            if ($variant['variant'] === 'PREMIUM_AUTHORITY' && !empty($variant['content_text'])) {
                $cvText = $variant['content_text'];
                $variantLabel = 'PREMIUM_AUTHORITY';
                break;
            }
            if ($variant['variant'] === 'ATS' && !empty($variant['content_text'])) {
                $cvText = $variant['content_text'];
            }
        }

        if (!$cvText) {
            throw new \RuntimeException('No CV variant text available for DOCX generation.');
        }

        $tempPath = $this->docxReportService->generateCvDocx($cvText, $variantLabel);
        $filename = "agilemania-{$typeSlug}-{$evaluationId}.docx";

        return [
            'type' => 'docx',
            'path' => $tempPath,
            'filename' => $filename,
        ];
    }
}
