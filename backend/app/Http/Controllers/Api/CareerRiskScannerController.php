<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrsSubmitRequest;
use App\Jobs\RunCareerRiskScannerJob;
use App\Models\CrsQuestion;
use App\Models\CrsScan;
use App\Services\CareerRiskScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CareerRiskScannerController extends Controller
{
    public function __construct(
        private CareerRiskScoringService $scoringService,
    ) {}

    /**
     * Get all questions grouped by section.
     *
     * GET /api/v1/career-risk-scanner/questions
     */
    public function questions(): JsonResponse
    {
        $questions = CrsQuestion::orderBy('sort_order')->get();

        $sections = $questions->groupBy('section_number')->map(function ($group) {
            $first = $group->first();

            return [
                'section_number' => $first->section_number,
                'section_name' => $first->section_name,
                'questions' => $group->map(fn (CrsQuestion $q) => [
                    'id' => $q->id,
                    'question_number' => $q->question_number,
                    'question_text' => $q->question_text,
                    'options' => collect($q->options)->map(fn ($opt) => [
                        'label' => $opt['label'],
                    ])->toArray(),
                    'is_optional' => $q->is_optional,
                ])->values()->toArray(),
            ];
        })->values()->toArray();

        return response()->json(['sections' => $sections]);
    }

    /**
     * Submit answers, compute scores, dispatch AI report job.
     *
     * POST /api/v1/career-risk-scanner/submit
     */
    public function submit(CrsSubmitRequest $request): JsonResponse
    {
        $user = $request->user();

        // Ensure profile is confirmed
        $profile = $user->profile;
        if (!$profile || $profile->status !== 'confirmed') {
            return response()->json([
                'message' => 'Please complete and confirm your profile before running a scan.',
            ], 422);
        }

        // Check for already-running scan
        $running = CrsScan::where('user_id', $user->id)
            ->whereIn('status', [CrsScan::STATUS_PENDING, CrsScan::STATUS_RUNNING])
            ->first();

        if ($running) {
            return response()->json([
                'message' => 'A scan is already in progress.',
                'scan_id' => $running->id,
                'status' => $running->status,
            ], 409);
        }

        $answers = $request->validated()['answers'];

        // Compute scores
        $scores = $this->scoringService->computeScores($answers);

        // Extract confidence signal from Q27
        $confidenceSignal = null;
        if (isset($answers[27])) {
            $q27 = CrsQuestion::where('question_number', 27)->first();
            if ($q27 && isset($q27->options[$answers[27]])) {
                $confidenceSignal = $q27->options[$answers[27]]['label'];
            }
        }

        // Create scan record
        $scan = CrsScan::create([
            'user_id' => $user->id,
            'answers_json' => $answers,
            'd1_score' => $scores['d1_score'],
            'd2_score' => $scores['d2_score'],
            'd3_score' => $scores['d3_score'],
            'd4_score' => $scores['d4_score'],
            'd5_score' => $scores['d5_score'],
            'd6_score' => $scores['d6_score'],
            'final_risk_score' => $scores['final_risk_score'],
            'risk_band' => $scores['risk_band'],
            'top_risk_drivers' => $scores['top_risk_drivers'],
            'protective_strengths' => $scores['protective_strengths'],
            'confidence_signal' => $confidenceSignal,
            'status' => CrsScan::STATUS_PENDING,
        ]);

        // Dispatch AI report generation job
        RunCareerRiskScannerJob::dispatch($user->id, $scan->id);

        return response()->json([
            'message' => 'Scan started.',
            'scan_id' => $scan->id,
            'status' => 'pending',
            'scores' => [
                'd1' => $scores['d1_score'],
                'd2' => $scores['d2_score'],
                'd3' => $scores['d3_score'],
                'd4' => $scores['d4_score'],
                'd5' => $scores['d5_score'],
                'd6' => $scores['d6_score'],
                'final_risk_score' => $scores['final_risk_score'],
                'risk_band' => $scores['risk_band'],
            ],
        ], 202);
    }

    /**
     * Get latest scan status for current user.
     *
     * GET /api/v1/career-risk-scanner/status
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        // Check for in-progress scan first
        $scan = CrsScan::where('user_id', $user->id)
            ->whereIn('status', [CrsScan::STATUS_PENDING, CrsScan::STATUS_RUNNING])
            ->latest()
            ->first();

        // Then check for latest completed
        if (!$scan) {
            $scan = CrsScan::where('user_id', $user->id)
                ->where('status', CrsScan::STATUS_COMPLETED)
                ->latest()
                ->first();
        }

        if (!$scan) {
            return response()->json([
                'has_scan' => false,
                'scan_id' => null,
                'status' => null,
            ]);
        }

        $response = [
            'has_scan' => true,
            'scan_id' => $scan->id,
            'status' => $scan->status,
            'error_message' => $scan->status === CrsScan::STATUS_FAILED ? $scan->error_message : null,
            'created_at' => $scan->created_at->toIso8601String(),
        ];

        if ($scan->status === CrsScan::STATUS_COMPLETED) {
            $response['scores'] = [
                'd1' => $scan->d1_score,
                'd2' => $scan->d2_score,
                'd3' => $scan->d3_score,
                'd4' => $scan->d4_score,
                'd5' => $scan->d5_score,
                'd6' => $scan->d6_score,
                'final_risk_score' => $scan->final_risk_score,
                'risk_band' => $scan->risk_band,
            ];
        }

        return response()->json($response);
    }

    /**
     * Get full scan result with AI report.
     *
     * GET /api/v1/career-risk-scanner/result/{scanId}
     */
    public function result(Request $request, int $scanId): JsonResponse
    {
        $user = $request->user();

        $scan = CrsScan::where('id', $scanId)
            ->where('user_id', $user->id)
            ->first();

        if (!$scan) {
            return response()->json(['message' => 'Scan not found.'], 404);
        }

        return response()->json([
            'scan_id' => $scan->id,
            'status' => $scan->status,
            'answers' => $scan->answers_json,
            'scores' => [
                'd1' => $scan->d1_score,
                'd2' => $scan->d2_score,
                'd3' => $scan->d3_score,
                'd4' => $scan->d4_score,
                'd5' => $scan->d5_score,
                'd6' => $scan->d6_score,
                'final_risk_score' => $scan->final_risk_score,
                'risk_band' => $scan->risk_band,
            ],
            'top_risk_drivers' => $scan->top_risk_drivers,
            'protective_strengths' => $scan->protective_strengths,
            'confidence_signal' => $scan->confidence_signal,
            'report' => $scan->report_json,
            'created_at' => $scan->created_at->toIso8601String(),
            'completed_at' => $scan->completed_at?->toIso8601String(),
        ]);
    }
}
