<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OnboardingConfirmRequest;
use App\Http\Requests\OnboardingSubmitRequest;
use App\Http\Resources\UserProfileResource;
use App\Models\FocusArea;
use App\Models\UserProfile;
use App\Services\OpenAiParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function __construct(
        private OpenAiParserService $parserService
    ) {}

    /**
     * Get active focus areas.
     * GET /api/v1/focus-areas
     */
    public function focusAreas(): JsonResponse
    {
        $focusAreas = FocusArea::active()
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return response()->json(['focus_areas' => $focusAreas]);
    }

    /**
     * Submit onboarding data and upload CV.
     * POST /api/v1/onboarding/submit
     */
    public function submit(OnboardingSubmitRequest $request): JsonResponse
    {
        $user = $request->user();

        // Store CV file
        $cvPath = $request->file('cv_file')->store('cv', 'local');

        // Update user's linkedin_url
        $user->update(['linkedin_url' => $request->linkedin_url]);

        // Create or update user profile
        $profile = UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'linkedin_url' => $request->linkedin_url,
                'cv_path' => $cvPath,
                'focus_area' => $request->focus_area,
                'target_role' => $request->target_role,
                'location' => $request->location,
                'status' => 'pending',
            ]
        );

        return response()->json([
            'message' => 'Onboarding data submitted successfully',
            'profile_id' => $profile->id,
        ]);
    }

    /**
     * Parse CV and LinkedIn using OpenAI.
     * POST /api/v1/onboarding/parse
     */
    public function parse(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->profile;

        if (!$profile || !$profile->cv_path) {
            return response()->json([
                'message' => 'Please submit onboarding data first.',
            ], 422);
        }

        $cvFullPath = storage_path('app/' . $profile->cv_path);

        if (!file_exists($cvFullPath)) {
            return response()->json([
                'message' => 'CV file not found. Please re-upload.',
            ], 422);
        }

        try {
            $parsed = $this->parserService->parseProfile($cvFullPath, $profile->linkedin_url);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to parse CV. Please try again.',
            ], 500);
        }

        $profile->update([
            'parsed_name' => $parsed['name'],
            'parsed_age' => $parsed['age'],
            'parsed_phone' => $parsed['phone'],
            'parsed_mobile_country_code' => $parsed['mobile_country_code'],
            'parsed_email' => $parsed['email'],
            'parsed_experience_years' => $parsed['experience_years'],
            'parsed_qualification' => $parsed['highest_qualification'],
            'parsed_institute' => $parsed['institute_name'],
            'parsed_job_title' => $parsed['current_job_title'],
            'parsed_certifications' => $parsed['certifications'],
            'raw_parse_response' => $parsed,
            'status' => 'parsed',
        ]);

        return response()->json([
            'message' => 'Profile parsed successfully',
            'parsed_data' => new UserProfileResource($profile->fresh()),
        ]);
    }

    /**
     * Confirm parsed profile data.
     * POST /api/v1/onboarding/confirm
     */
    public function confirm(OnboardingConfirmRequest $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->profile;

        if (!$profile) {
            return response()->json([
                'message' => 'No profile found. Please complete onboarding first.',
            ], 422);
        }

        $profile->update(array_merge(
            $request->validated(),
            ['status' => 'confirmed']
        ));

        return response()->json([
            'message' => 'Profile confirmed successfully',
            'profile' => new UserProfileResource($profile->fresh()),
        ]);
    }

    /**
     * Get user profile.
     * GET /api/v1/profile
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->profile;

        if (!$profile) {
            return response()->json([
                'message' => 'No profile found',
                'profile' => null,
            ]);
        }

        return response()->json([
            'profile' => new UserProfileResource($profile),
        ]);
    }
}
