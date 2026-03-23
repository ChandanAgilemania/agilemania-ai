<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientCreditsException;
use App\Http\Controllers\Controller;
use App\Jobs\RunNarrativeBuilderJob;
use App\Models\Evaluation;
use App\Models\NarrativeBuild;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NarrativeBuilderController extends Controller
{
    public function __construct(
        private CreditService $creditService,
    ) {}

    /**
     * Trigger career narrative generation.
     *
     * POST /api/v1/career-narrative/generate
     */
    public function generate(Request $request): JsonResponse
    {
        $user = $request->user();

        // Find the latest completed evaluation
        $evaluation = Evaluation::where('user_id', $user->id)
            ->where('status', Evaluation::STATUS_COMPLETED)
            ->latest()
            ->first();

        if (!$evaluation) {
            return response()->json([
                'message' => 'No completed evaluation found. Please run an evaluation first.',
            ], 422);
        }

        // Check for existing narrative build
        $existing = NarrativeBuild::where('user_id', $user->id)
            ->where('evaluation_id', $evaluation->id)
            ->latest()
            ->first();

        if ($existing) {
            if (in_array($existing->status, [NarrativeBuild::STATUS_PENDING, NarrativeBuild::STATUS_RUNNING])) {
                return response()->json([
                    'message' => 'Narrative generation already in progress.',
                    'narrative_build_id' => $existing->id,
                    'status' => $existing->status,
                    'progress_step' => $existing->progress_step,
                ], 409);
            }

            if ($existing->status === NarrativeBuild::STATUS_COMPLETED) {
                return response()->json([
                    'message' => 'Career narrative already generated.',
                    'narrative_build_id' => $existing->id,
                    'status' => 'completed',
                    'already_exists' => true,
                ]);
            }
        }

        // Credit check and deduction (admin exempt)
        if ($user->role !== User::ROLE_ADMIN) {
            if (!$user->hasCredits(1)) {
                return response()->json([
                    'message' => 'Insufficient credits. You need 1 credit to generate a career narrative.',
                    'credits_available' => $user->credits,
                    'credits_required' => 1,
                ], 403);
            }

            try {
                $this->creditService->deduct($user, 1, 'Career narrative generation');
            } catch (InsufficientCreditsException $e) {
                return $e->render();
            }
        }

        // Create NarrativeBuild record
        $build = NarrativeBuild::create([
            'evaluation_id' => $evaluation->id,
            'user_id' => $user->id,
            'status' => NarrativeBuild::STATUS_PENDING,
            'progress_step' => 'starting',
        ]);

        // Dispatch the job
        RunNarrativeBuilderJob::dispatch($user->id, $build->id);

        return response()->json([
            'message' => 'Narrative generation started.',
            'narrative_build_id' => $build->id,
            'status' => 'pending',
        ], 202);
    }

    /**
     * Get narrative generation status.
     *
     * GET /api/v1/career-narrative/status
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        $build = NarrativeBuild::where('user_id', $user->id)
            ->latest()
            ->first();

        if (!$build) {
            return response()->json([
                'has_narrative' => false,
                'narrative_build_id' => null,
                'status' => null,
                'progress_step' => null,
            ]);
        }

        return response()->json([
            'has_narrative' => true,
            'narrative_build_id' => $build->id,
            'status' => $build->status,
            'progress_step' => $build->progress_step,
            'error_message' => $build->error_message,
        ]);
    }

    /**
     * View full narrative result (no credit deduction).
     *
     * GET /api/v1/career-narrative/{id}
     */
    public function view(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $build = NarrativeBuild::where('id', $id)
            ->where('user_id', $user->id)
            ->where('status', NarrativeBuild::STATUS_COMPLETED)
            ->first();

        if (!$build) {
            return response()->json(['message' => 'No narrative found.'], 404);
        }

        return response()->json([
            'narrative_build_id' => $build->id,
            'evaluation_id' => $build->evaluation_id,
            'status' => $build->status,
            'narrative_json' => $build->narrative_json,
        ]);
    }
}
