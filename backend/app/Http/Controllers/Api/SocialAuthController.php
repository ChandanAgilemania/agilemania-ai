<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    private const ALLOWED_PROVIDERS = ['google', 'linkedin'];

    public function redirect(string $provider): JsonResponse
    {
        $this->validateProvider($provider);

        $driverName = $this->getDriverName($provider);
        $url = Socialite::driver($driverName)->stateless()->redirect()->getTargetUrl();

        return response()->json(['redirect_url' => $url]);
    }

    public function callback(string $provider): RedirectResponse
    {
        $this->validateProvider($provider);

        $driverName = $this->getDriverName($provider);
        $frontendUrl = config('app.frontend_url', 'http://localhost:4200');

        try {
            $socialUser = Socialite::driver($driverName)->stateless()->user();
        } catch (\Exception $e) {
            \Log::error("OAuth {$provider} callback failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'query_params' => request()->query(),
            ]);
            return redirect("{$frontendUrl}/login?error=oauth_failed&message=" . urlencode('Authentication failed. Please try again.'));
        }

        $user = User::where('email', $socialUser->getEmail())->first();

        if ($user) {
            if (!$user->provider) {
                $user->update([
                    'provider' => $provider,
                    'provider_id' => $socialUser->getId(),
                    'avatar' => $socialUser->getAvatar(),
                ]);
            } else {
                $user->update(['avatar' => $socialUser->getAvatar()]);
            }
        } else {
            $linkedinUrl = null;
            if ($provider === 'linkedin') {
                // Attempt to extract LinkedIn URL from Socialite user data
                $linkedinUrl = $this->extractLinkedinUrl($socialUser);
            }

            $user = User::create([
                'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User',
                'email' => $socialUser->getEmail(),
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
                'linkedin_url' => $linkedinUrl,
                'role' => User::ROLE_FREE,
                'credits' => User::DEFAULT_FREE_CREDITS,
                'password' => null,
            ]);

            CreditTransaction::create([
                'user_id' => $user->id,
                'amount' => User::DEFAULT_FREE_CREDITS,
                'balance_after' => User::DEFAULT_FREE_CREDITS,
                'type' => 'initial',
                'description' => 'Welcome credits on signup',
            ]);
        }

        // For LinkedIn users, try to update linkedin_url if not set
        if ($provider === 'linkedin' && !$user->linkedin_url) {
            $linkedinUrl = $this->extractLinkedinUrl($socialUser);
            if ($linkedinUrl) {
                $user->update(['linkedin_url' => $linkedinUrl]);
            }
        }

        $token = $user->createToken('auth-token')->plainTextToken;
        $userData = urlencode(json_encode((new UserResource($user))->resolve()));

        // For Google OAuth, flag that we need LinkedIn URL if not set
        $needsLinkedinUrl = ($provider === 'google' && !$user->linkedin_url) ? '1' : '0';

        return redirect("{$frontendUrl}/auth/callback?token={$token}&user={$userData}&needs_linkedin_url={$needsLinkedinUrl}");
    }

    private function validateProvider(string $provider): void
    {
        if (!in_array($provider, self::ALLOWED_PROVIDERS)) {
            abort(422, 'Invalid authentication provider.');
        }
    }

    private function getDriverName(string $provider): string
    {
        return $provider === 'linkedin' ? 'linkedin-openid' : $provider;
    }

    /**
     * Attempt to extract LinkedIn profile URL from Socialite user data.
     */
    private function extractLinkedinUrl($socialUser): ?string
    {
        // Try different approaches to get the LinkedIn profile URL
        // The linkedin-openid driver may provide it via different methods
        if (method_exists($socialUser, 'getProfileUrl') && $socialUser->getProfileUrl()) {
            return $socialUser->getProfileUrl();
        }

        // Try the raw user data
        $rawUser = $socialUser->getRaw() ?? [];
        if (!empty($rawUser['vanityName'])) {
            return 'https://linkedin.com/in/' . $rawUser['vanityName'];
        }

        // Construct from nickname if available
        $nickname = $socialUser->getNickname();
        if ($nickname) {
            return 'https://linkedin.com/in/' . $nickname;
        }

        return null;
    }
}
