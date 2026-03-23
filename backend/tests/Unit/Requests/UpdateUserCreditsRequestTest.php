<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\UpdateUserCreditsRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateUserCreditsRequestTest extends TestCase
{
    use RefreshDatabase;

    private function makeRequest(?User $user = null): UpdateUserCreditsRequest
    {
        $request = new UpdateUserCreditsRequest();
        $request->setUserResolver(fn () => $user);
        return $request;
    }

    private function validate(array $data): \Illuminate\Validation\Validator
    {
        $request = new UpdateUserCreditsRequest();
        return Validator::make($data, $request->rules());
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

    public function test_credits_field_is_required(): void
    {
        $validator = $this->validate([]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('credits', $validator->errors()->toArray());
    }

    public function test_credits_must_be_integer(): void
    {
        $validator = $this->validate(['credits' => 'abc']);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('credits', $validator->errors()->toArray());
    }

    public function test_credits_must_be_non_negative(): void
    {
        $validator = $this->validate(['credits' => -1]);

        $this->assertTrue($validator->fails());
    }

    public function test_zero_credits_is_valid(): void
    {
        $validator = $this->validate(['credits' => 0]);

        $this->assertFalse($validator->fails());
    }

    public function test_description_is_optional(): void
    {
        $validator = $this->validate(['credits' => 10]);

        $this->assertFalse($validator->fails());
    }

    public function test_description_max_length_255(): void
    {
        $validator = $this->validate([
            'credits' => 10,
            'description' => str_repeat('a', 256),
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('description', $validator->errors()->toArray());
    }
}
