<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\UpdateUserRoleRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateUserRoleRequestTest extends TestCase
{
    use RefreshDatabase;

    private function makeRequest(?User $user = null): UpdateUserRoleRequest
    {
        $request = new UpdateUserRoleRequest();
        $request->setUserResolver(fn () => $user);
        return $request;
    }

    private function validate(array $data): \Illuminate\Validation\Validator
    {
        $request = new UpdateUserRoleRequest();
        return Validator::make($data, $request->rules(), $request->messages());
    }

    public function test_admin_user_is_authorized(): void
    {
        $admin = User::factory()->admin()->create();
        $request = $this->makeRequest($admin);

        $this->assertTrue($request->authorize());
    }

    public function test_non_admin_user_is_not_authorized(): void
    {
        $user = User::factory()->create(['role' => 'free']);
        $request = $this->makeRequest($user);

        $this->assertFalse($request->authorize());
    }

    public function test_unauthenticated_user_is_not_authorized(): void
    {
        $request = $this->makeRequest(null);

        $this->assertFalse($request->authorize());
    }

    public function test_role_field_is_required(): void
    {
        $validator = $this->validate([]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('role', $validator->errors()->toArray());
    }

    public function test_valid_roles_pass_validation(): void
    {
        foreach (['free', 'pro', 'pro_plus', 'elite', 'admin'] as $role) {
            $validator = $this->validate(['role' => $role]);
            $this->assertFalse($validator->fails(), "Role '{$role}' should be valid");
        }
    }

    public function test_invalid_role_fails_validation(): void
    {
        $validator = $this->validate(['role' => 'superadmin']);

        $this->assertTrue($validator->fails());
    }

    public function test_custom_error_message_for_invalid_role(): void
    {
        $validator = $this->validate(['role' => 'invalid']);

        $errors = $validator->errors()->get('role');
        $this->assertContains('Role must be one of: free, pro, pro_plus, elite, admin.', $errors);
    }
}
