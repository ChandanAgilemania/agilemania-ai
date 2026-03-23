<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($request->validated('password')),
            'role' => User::ROLE_FREE,
            'credits' => User::DEFAULT_FREE_CREDITS,
            'linkedin_url' => $request->validated('linkedin_url'),
        ]);

        CreditTransaction::create([
            'user_id' => $user->id,
            'amount' => User::DEFAULT_FREE_CREDITS,
            'balance_after' => User::DEFAULT_FREE_CREDITS,
            'type' => 'initial',
            'description' => 'Welcome credits on signup',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully',
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 201);
    }

    /**
     * Authenticate user and return token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        // Check if user exists and uses OAuth-only (no password)
        if ($user && is_null($user->password)) {
            throw ValidationException::withMessages([
                'email' => ['This account uses ' . ucfirst($user->provider) . ' sign-in. Please use the ' . ucfirst($user->provider) . ' login button.'],
            ]);
        }

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user->load('profile');
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Get authenticated user.
     */
    public function user(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('profile');

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Logout user and revoke current token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Successfully logged out',
        ]);
    }

    /**
     * Logout user from all devices (revoke all tokens).
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Successfully logged out from all devices',
        ]);
    }

    /**
     * Update LinkedIn URL for the authenticated user.
     * Used by Google OAuth users who need to provide their LinkedIn URL post-signup.
     */
    public function updateLinkedinUrl(Request $request): JsonResponse
    {
        $request->validate([
            'linkedin_url' => [
                'required',
                'url',
                'regex:/^https?:\/\/(www\.)?linkedin\.com\/in\/[\w-]+\/?$/',
                'unique:users,linkedin_url,' . $request->user()->id,
            ],
        ], [
            'linkedin_url.required' => 'LinkedIn profile URL is required.',
            'linkedin_url.regex' => 'Please enter a valid LinkedIn profile URL.',
            'linkedin_url.unique' => 'This LinkedIn profile is already associated with another account.',
        ]);

        $request->user()->update(['linkedin_url' => $request->linkedin_url]);

        return response()->json([
            'message' => 'LinkedIn URL updated successfully',
            'user' => new UserResource($request->user()->fresh()),
        ]);
    }
}
