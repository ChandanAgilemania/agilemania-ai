<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class EnsureUserHasRoleTest extends TestCase
{
    use RefreshDatabase;

    private EnsureUserHasRole $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new EnsureUserHasRole();
    }

    private function createRequest(?User $user = null): Request
    {
        $request = Request::create('/test', 'GET');
        $request->setUserResolver(fn () => $user);
        return $request;
    }

    private function passThrough(): \Closure
    {
        return fn ($req) => response()->json(['ok' => true]);
    }

    public function test_unauthenticated_request_returns_403(): void
    {
        $request = $this->createRequest(null);

        $response = $this->middleware->handle($request, $this->passThrough(), 'admin');

        $this->assertEquals(403, $response->getStatusCode());
        $this->assertEquals('Insufficient permissions.', $response->getData()->message);
    }

    public function test_user_with_matching_role_passes_through(): void
    {
        $user = User::factory()->admin()->create();
        $request = $this->createRequest($user);

        $response = $this->middleware->handle($request, $this->passThrough(), 'admin');

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_user_with_non_matching_role_returns_403(): void
    {
        $user = User::factory()->create(['role' => 'free']);
        $request = $this->createRequest($user);

        $response = $this->middleware->handle($request, $this->passThrough(), 'admin');

        $this->assertEquals(403, $response->getStatusCode());
    }

    public function test_multiple_allowed_roles_accepts_any_match(): void
    {
        $user = User::factory()->pro()->create();
        $request = $this->createRequest($user);

        $response = $this->middleware->handle($request, $this->passThrough(), 'admin', 'pro');

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_admin_role_passes_when_admin_is_allowed(): void
    {
        $user = User::factory()->admin()->create();
        $request = $this->createRequest($user);

        $response = $this->middleware->handle($request, $this->passThrough(), 'admin', 'pro');

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_free_user_rejected_when_only_paid_tiers_and_admin_allowed(): void
    {
        $user = User::factory()->create(['role' => 'free']);
        $request = $this->createRequest($user);

        $response = $this->middleware->handle($request, $this->passThrough(), 'admin', 'pro', 'pro_plus', 'elite');

        $this->assertEquals(403, $response->getStatusCode());
    }
}
