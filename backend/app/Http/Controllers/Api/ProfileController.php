<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserProfileResource;
use App\Services\OpenAiParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function __construct(
        private OpenAiParserService $parserService
    ) {}

    /**
     * Update personal info fields on the user profile.
     * PUT /api/v1/profile
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->profile;

        if (!$profile) {
            return response()->json([
                'message' => 'No profile found. Please complete onboarding first.',
            ], 422);
        }

        $profile->update($request->validated());

        return response()->json([
            'message' => 'Profile updated successfully.',
            'profile' => new UserProfileResource($profile->fresh()),
        ]);
    }

    /**
     * Upload or update profile photo.
     * POST /api/v1/profile/photo
     */
    public function uploadPhoto(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'max:2048'], // 2MB max
        ]);

        $user = $request->user();
        $profile = $user->profile;

        if (!$profile) {
            return response()->json([
                'message' => 'No profile found. Please complete onboarding first.',
            ], 422);
        }

        // Delete old photo if exists
        if ($profile->photo_path && Storage::disk('local')->exists($profile->photo_path)) {
            Storage::disk('local')->delete($profile->photo_path);
        }

        $photoPath = $request->file('photo')->store('photos', 'local');

        $profile->update(['photo_path' => $photoPath]);

        return response()->json([
            'message' => 'Photo uploaded successfully.',
            'photo_path' => $photoPath,
            'profile' => new UserProfileResource($profile->fresh()),
        ]);
    }

    /**
     * Re-upload CV and re-trigger OpenAI parsing.
     * POST /api/v1/profile/reparse
     */
    public function reparse(Request $request): JsonResponse
    {
        $request->validate([
            'cv_file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'], // 5MB max
            'linkedin_url' => ['nullable', 'url', 'max:500'],
            'focus_area' => ['nullable', 'string', 'max:255'],
            'target_role' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $profile = $user->profile;

        if (!$profile) {
            return response()->json([
                'message' => 'No profile found. Please complete onboarding first.',
            ], 422);
        }

        // Delete old CV if exists
        if ($profile->cv_path && Storage::disk('local')->exists($profile->cv_path)) {
            Storage::disk('local')->delete($profile->cv_path);
        }

        // Store new CV file
        $cvPath = $request->file('cv_file')->store('cv', 'local');

        // Update profile with new CV and optional fields
        $updateData = ['cv_path' => $cvPath, 'status' => 'pending'];

        if ($request->filled('linkedin_url')) {
            $updateData['linkedin_url'] = $request->linkedin_url;
            $user->update(['linkedin_url' => $request->linkedin_url]);
        }

        if ($request->filled('focus_area')) {
            $updateData['focus_area'] = $request->focus_area;
        }

        if ($request->filled('target_role')) {
            $updateData['target_role'] = $request->target_role;
        }

        if ($request->filled('location')) {
            $updateData['location'] = $request->location;
        }

        $profile->update($updateData);

        // Re-parse with OpenAI
        $cvFullPath = storage_path('app/' . $cvPath);

        try {
            $parsed = $this->parserService->parseProfile($cvFullPath, $profile->linkedin_url ?? '');
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'CV uploaded but parsing failed. Please try again.',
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
            'message' => 'CV re-parsed successfully.',
            'profile' => new UserProfileResource($profile->fresh()),
        ]);
    }
}
