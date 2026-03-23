<?php

namespace Tests\Unit\Resources;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_resource_contains_all_expected_fields(): void
    {
        $user = User::factory()->create();
        $resource = new UserResource($user);
        $array = $resource->toArray(new Request());

        $expectedKeys = ['id', 'name', 'email', 'email_verified_at', 'role', 'credits', 'avatar', 'provider', 'created_at', 'updated_at'];
        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $array);
        }
    }

    public function test_user_resource_formats_dates_as_iso_string(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $resource = new UserResource($user);
        $array = $resource->toArray(new Request());

        $this->assertNotNull($array['email_verified_at']);
        $this->assertNotNull($array['created_at']);
        $this->assertIsString($array['created_at']);
    }

    public function test_user_resource_includes_role_and_credits(): void
    {
        $user = User::factory()->paid()->create();
        $resource = new UserResource($user);
        $array = $resource->toArray(new Request());

        $this->assertEquals('pro', $array['role']);
        $this->assertEquals(50, $array['credits']);
    }

    public function test_user_resource_handles_null_email_verified_at(): void
    {
        $user = User::factory()->unverified()->create();
        $resource = new UserResource($user);
        $array = $resource->toArray(new Request());

        $this->assertNull($array['email_verified_at']);
    }

    public function test_user_resource_includes_provider_and_avatar(): void
    {
        $user = User::factory()->withGoogle()->create(['avatar' => 'https://example.com/avatar.jpg']);
        $resource = new UserResource($user);
        $array = $resource->toArray(new Request());

        $this->assertEquals('google', $array['provider']);
        $this->assertEquals('https://example.com/avatar.jpg', $array['avatar']);
    }

    public function test_user_resource_does_not_expose_password(): void
    {
        $user = User::factory()->create();
        $resource = new UserResource($user);
        $array = $resource->toArray(new Request());

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }
}
