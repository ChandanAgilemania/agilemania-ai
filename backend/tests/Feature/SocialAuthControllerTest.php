<?php

namespace Tests\Feature;

use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class SocialAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    private function mockSocialiteUser(array $overrides = []): SocialiteUser
    {
        $defaults = [
            'email' => 'oauth@example.com',
            'name' => 'OAuth User',
            'id' => 'provider-id-123',
            'avatar' => 'https://example.com/avatar.jpg',
            'nickname' => null,
        ];

        $data = array_merge($defaults, $overrides);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getEmail')->andReturn($data['email']);
        $socialiteUser->shouldReceive('getName')->andReturn($data['name']);
        $socialiteUser->shouldReceive('getId')->andReturn($data['id']);
        $socialiteUser->shouldReceive('getAvatar')->andReturn($data['avatar']);
        $socialiteUser->shouldReceive('getNickname')->andReturn($data['nickname']);
        $socialiteUser->shouldReceive('getRaw')->andReturn([]);

        return $socialiteUser;
    }

    private function mockSocialiteRedirect(string $driver, string $url): void
    {
        $redirect = Mockery::mock();
        $redirect->shouldReceive('getTargetUrl')->andReturn($url);

        $stateless = Mockery::mock();
        $stateless->shouldReceive('redirect')->andReturn($redirect);

        $driverMock = Mockery::mock();
        $driverMock->shouldReceive('stateless')->andReturn($stateless);

        Socialite::shouldReceive('driver')
            ->with($driver)
            ->andReturn($driverMock);
    }

    private function mockSocialiteCallback(string $driver, SocialiteUser $socialiteUser): void
    {
        $stateless = Mockery::mock();
        $stateless->shouldReceive('user')->andReturn($socialiteUser);

        $driverMock = Mockery::mock();
        $driverMock->shouldReceive('stateless')->andReturn($stateless);

        Socialite::shouldReceive('driver')
            ->with($driver)
            ->andReturn($driverMock);
    }

    private function mockSocialiteCallbackFailure(string $driver): void
    {
        $stateless = Mockery::mock();
        $stateless->shouldReceive('user')->andThrow(new \Exception('OAuth error'));

        $driverMock = Mockery::mock();
        $driverMock->shouldReceive('stateless')->andReturn($stateless);

        Socialite::shouldReceive('driver')
            ->with($driver)
            ->andReturn($driverMock);
    }

    // --- Provider validation ---

    public function test_redirect_rejects_invalid_provider(): void
    {
        $response = $this->getJson('/api/v1/auth/github/redirect');
        $response->assertStatus(422);
    }

    public function test_callback_rejects_invalid_provider(): void
    {
        $response = $this->getJson('/api/v1/auth/github/callback');
        $response->assertStatus(422);
    }

    // --- redirect() ---

    public function test_redirect_returns_google_oauth_url(): void
    {
        $this->mockSocialiteRedirect('google', 'https://accounts.google.com/o/oauth2/auth?client_id=...');

        $response = $this->getJson('/api/v1/auth/google/redirect');

        $response->assertOk()
            ->assertJsonStructure(['redirect_url'])
            ->assertJson(['redirect_url' => 'https://accounts.google.com/o/oauth2/auth?client_id=...']);
    }

    public function test_redirect_returns_linkedin_oauth_url(): void
    {
        $this->mockSocialiteRedirect('linkedin-openid', 'https://www.linkedin.com/oauth/v2/authorization?...');

        $response = $this->getJson('/api/v1/auth/linkedin/redirect');

        $response->assertOk()
            ->assertJson(['redirect_url' => 'https://www.linkedin.com/oauth/v2/authorization?...']);
    }

    // --- callback() - new user ---

    public function test_callback_creates_new_user_from_google(): void
    {
        $socialiteUser = $this->mockSocialiteUser();
        $this->mockSocialiteCallback('google', $socialiteUser);

        $response = $this->getJson('/api/v1/auth/google/callback');

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'oauth@example.com',
            'name' => 'OAuth User',
            'provider' => 'google',
            'provider_id' => 'provider-id-123',
        ]);
    }

    public function test_callback_sets_initial_credits_for_new_user(): void
    {
        $socialiteUser = $this->mockSocialiteUser();
        $this->mockSocialiteCallback('google', $socialiteUser);

        $this->getJson('/api/v1/auth/google/callback');

        $user = User::where('email', 'oauth@example.com')->first();
        $this->assertEquals(User::DEFAULT_FREE_CREDITS, $user->credits);
        $this->assertEquals(User::ROLE_FREE, $user->role);
    }

    public function test_callback_creates_initial_credit_transaction(): void
    {
        $socialiteUser = $this->mockSocialiteUser();
        $this->mockSocialiteCallback('google', $socialiteUser);

        $this->getJson('/api/v1/auth/google/callback');

        $user = User::where('email', 'oauth@example.com')->first();
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'amount' => User::DEFAULT_FREE_CREDITS,
            'balance_after' => User::DEFAULT_FREE_CREDITS,
            'type' => 'initial',
            'description' => 'Welcome credits on signup',
        ]);
    }

    public function test_callback_redirects_to_frontend_with_token_and_user_data(): void
    {
        $socialiteUser = $this->mockSocialiteUser();
        $this->mockSocialiteCallback('google', $socialiteUser);

        $response = $this->getJson('/api/v1/auth/google/callback');

        $response->assertRedirect();
        $redirectUrl = $response->headers->get('Location');
        $this->assertStringContainsString('/auth/callback', $redirectUrl);
        $this->assertStringContainsString('token=', $redirectUrl);
        $this->assertStringContainsString('user=', $redirectUrl);
    }

    // --- callback() - existing user without provider ---

    public function test_callback_links_provider_to_existing_email_user(): void
    {
        $existingUser = User::factory()->create([
            'email' => 'existing@example.com',
            'provider' => null,
            'provider_id' => null,
        ]);

        $socialiteUser = $this->mockSocialiteUser(['email' => 'existing@example.com']);
        $this->mockSocialiteCallback('google', $socialiteUser);

        $this->getJson('/api/v1/auth/google/callback');

        $existingUser->refresh();
        $this->assertEquals('google', $existingUser->provider);
        $this->assertEquals('provider-id-123', $existingUser->provider_id);
    }

    // --- callback() - existing user with provider ---

    public function test_callback_updates_avatar_for_existing_oauth_user(): void
    {
        $existingUser = User::factory()->withGoogle()->create([
            'email' => 'oauth@example.com',
            'avatar' => 'old-avatar.jpg',
        ]);

        $socialiteUser = $this->mockSocialiteUser(['avatar' => 'new-avatar.jpg']);
        $this->mockSocialiteCallback('google', $socialiteUser);

        $this->getJson('/api/v1/auth/google/callback');

        $existingUser->refresh();
        $this->assertEquals('new-avatar.jpg', $existingUser->avatar);
    }

    // --- callback() - error handling ---

    public function test_callback_redirects_to_login_with_error_on_oauth_failure(): void
    {
        $this->mockSocialiteCallbackFailure('google');

        $response = $this->getJson('/api/v1/auth/google/callback');

        $response->assertRedirect();
        $redirectUrl = $response->headers->get('Location');
        $this->assertStringContainsString('/login', $redirectUrl);
        $this->assertStringContainsString('error=oauth_failed', $redirectUrl);
    }

    // --- driver name mapping ---

    public function test_linkedin_uses_linkedin_openid_driver_name(): void
    {
        $socialiteUser = $this->mockSocialiteUser();
        $this->mockSocialiteCallback('linkedin-openid', $socialiteUser);

        $response = $this->getJson('/api/v1/auth/linkedin/callback');

        $response->assertRedirect();
    }

    public function test_google_uses_google_driver_name(): void
    {
        $socialiteUser = $this->mockSocialiteUser();
        $this->mockSocialiteCallback('google', $socialiteUser);

        $response = $this->getJson('/api/v1/auth/google/callback');

        $response->assertRedirect();
    }
}
