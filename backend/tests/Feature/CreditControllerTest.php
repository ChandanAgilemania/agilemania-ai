<?php

namespace Tests\Feature;

use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CreditControllerTest extends TestCase
{
    use RefreshDatabase;

    // --- index() ---

    public function test_authenticated_user_can_get_credits_and_transactions(): void
    {
        $user = User::factory()->create(['credits' => 10]);
        CreditTransaction::factory()->count(3)->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/credits');

        $response->assertOk()
            ->assertJsonStructure(['credits', 'role', 'transactions'])
            ->assertJson([
                'credits' => 10,
                'role' => 'free',
            ]);
    }

    public function test_unauthenticated_user_cannot_get_credits(): void
    {
        $response = $this->getJson('/api/v1/credits');

        $response->assertUnauthorized();
    }

    public function test_credits_response_includes_role_and_transactions(): void
    {
        $user = User::factory()->paid()->create();
        CreditTransaction::factory()->create(['user_id' => $user->id, 'type' => 'initial']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/credits');

        $response->assertOk()
            ->assertJson(['role' => 'pro'])
            ->assertJsonCount(1, 'transactions');
    }

    public function test_transactions_are_ordered_by_created_at_desc(): void
    {
        $user = User::factory()->create();
        $old = CreditTransaction::factory()->create([
            'user_id' => $user->id,
            'description' => 'old',
            'created_at' => now()->subDay(),
        ]);
        $new = CreditTransaction::factory()->create([
            'user_id' => $user->id,
            'description' => 'new',
            'created_at' => now(),
        ]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/credits');

        $transactions = $response->json('transactions');
        $this->assertEquals('new', $transactions[0]['description']);
        $this->assertEquals('old', $transactions[1]['description']);
    }

    public function test_transactions_limited_to_20(): void
    {
        $user = User::factory()->create();
        CreditTransaction::factory()->count(25)->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/credits');

        $response->assertJsonCount(20, 'transactions');
    }

    // --- deduct() ---

    public function test_user_can_deduct_credits_successfully(): void
    {
        $user = User::factory()->create(['credits' => 10]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/credits/deduct', [
            'amount' => 3,
            'description' => 'Test deduction',
        ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'Credits deducted successfully.',
                'credits_remaining' => 7,
            ]);
    }

    public function test_deduction_creates_credit_transaction_record(): void
    {
        $user = User::factory()->create(['credits' => 10]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/credits/deduct', [
            'amount' => 2,
            'description' => 'API call',
        ]);

        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'amount' => -2,
            'balance_after' => 8,
            'type' => 'usage',
            'description' => 'API call',
        ]);
    }

    public function test_deduction_updates_user_balance_correctly(): void
    {
        $user = User::factory()->create(['credits' => 10]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/credits/deduct', [
            'amount' => 4,
            'description' => 'Test',
        ]);

        $this->assertEquals(6, $user->fresh()->credits);
    }

    public function test_insufficient_credits_returns_403(): void
    {
        $user = User::factory()->create(['credits' => 2]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/credits/deduct', [
            'amount' => 5,
            'description' => 'Too expensive',
        ]);

        $response->assertForbidden()
            ->assertJson(['message' => 'Insufficient credits.']);
    }

    public function test_admin_can_deduct_without_losing_credits(): void
    {
        $admin = User::factory()->admin()->create(['credits' => 100]);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/credits/deduct', [
            'amount' => 5,
            'description' => 'Admin test',
        ]);

        $response->assertOk();
        $this->assertEquals(100, $admin->fresh()->credits);
    }

    public function test_deduction_requires_amount_field(): void
    {
        $user = User::factory()->create(['credits' => 10]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/credits/deduct', [
            'description' => 'Missing amount',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('amount');
    }

    public function test_deduction_requires_description_field(): void
    {
        $user = User::factory()->create(['credits' => 10]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/credits/deduct', [
            'amount' => 1,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('description');
    }

    public function test_deduction_amount_must_be_positive_integer(): void
    {
        $user = User::factory()->create(['credits' => 10]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/credits/deduct', [
            'amount' => 0,
            'description' => 'Zero amount',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('amount');
    }

    public function test_unauthenticated_user_cannot_deduct_credits(): void
    {
        $response = $this->postJson('/api/v1/credits/deduct', [
            'amount' => 1,
            'description' => 'Test',
        ]);

        $response->assertUnauthorized();
    }

    public function test_sequential_deductions_maintain_consistency(): void
    {
        $user = User::factory()->create(['credits' => 5]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/credits/deduct', [
            'amount' => 3,
            'description' => 'First deduction',
        ])->assertOk();

        $response = $this->postJson('/api/v1/credits/deduct', [
            'amount' => 3,
            'description' => 'Second deduction',
        ]);

        $response->assertForbidden();
        $this->assertEquals(2, $user->fresh()->credits);
    }
}
