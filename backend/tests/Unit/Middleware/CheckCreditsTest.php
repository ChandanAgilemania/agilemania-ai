<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\CheckCredits;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class CheckCreditsTest extends TestCase
{
    use RefreshDatabase;

    private CheckCredits $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new CheckCredits();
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

    public function test_unauthenticated_request_returns_401(): void
    {
        $request = $this->createRequest(null);

        $response = $this->middleware->handle($request, $this->passThrough());

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertEquals('Unauthenticated.', $response->getData()->message);
    }

    public function test_admin_user_bypasses_credit_check(): void
    {
        $admin = User::factory()->admin()->create(['credits' => 0]);
        $request = $this->createRequest($admin);

        $response = $this->middleware->handle($request, $this->passThrough());

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_user_with_sufficient_credits_passes_through(): void
    {
        $user = User::factory()->create(['credits' => 10]);
        $request = $this->createRequest($user);

        $response = $this->middleware->handle($request, $this->passThrough());

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_user_with_insufficient_credits_returns_403(): void
    {
        $user = User::factory()->create(['credits' => 0]);
        $request = $this->createRequest($user);

        $response = $this->middleware->handle($request, $this->passThrough());

        $this->assertEquals(403, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('Insufficient credits.', $data->message);
        $this->assertEquals(0, $data->credits_remaining);
        $this->assertEquals(1, $data->credits_required);
    }

    public function test_custom_amount_parameter_is_respected(): void
    {
        $user = User::factory()->create(['credits' => 3]);
        $request = $this->createRequest($user);

        $response = $this->middleware->handle($request, $this->passThrough(), 5);

        $this->assertEquals(403, $response->getStatusCode());
        $this->assertEquals(5, $response->getData()->credits_required);
    }

    public function test_user_with_exact_credits_required_passes_through(): void
    {
        $user = User::factory()->create(['credits' => 5]);
        $request = $this->createRequest($user);

        $response = $this->middleware->handle($request, $this->passThrough(), 5);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_user_with_zero_credits_is_rejected(): void
    {
        $user = User::factory()->create(['credits' => 0]);
        $request = $this->createRequest($user);

        $response = $this->middleware->handle($request, $this->passThrough());

        $this->assertEquals(403, $response->getStatusCode());
    }
}
