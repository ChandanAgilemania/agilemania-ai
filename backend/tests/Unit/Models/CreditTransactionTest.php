<?php

namespace Tests\Unit\Models;

use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_transaction_can_be_created_with_factory(): void
    {
        $transaction = CreditTransaction::factory()->create();

        $this->assertNotNull($transaction->id);
        $this->assertDatabaseHas('credit_transactions', ['id' => $transaction->id]);
    }

    public function test_fillable_attributes_are_correct(): void
    {
        $transaction = new CreditTransaction();

        $this->assertEquals(
            ['user_id', 'amount', 'balance_after', 'type', 'description', 'admin_id'],
            $transaction->getFillable()
        );
    }

    public function test_amount_is_cast_to_integer(): void
    {
        $transaction = CreditTransaction::factory()->create(['amount' => '10']);
        $this->assertIsInt($transaction->amount);
    }

    public function test_balance_after_is_cast_to_integer(): void
    {
        $transaction = CreditTransaction::factory()->create(['balance_after' => '50']);
        $this->assertIsInt($transaction->balance_after);
    }

    public function test_user_relationship_returns_belongs_to(): void
    {
        $transaction = new CreditTransaction();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $transaction->user());
    }

    public function test_admin_relationship_returns_belongs_to(): void
    {
        $transaction = new CreditTransaction();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $transaction->admin());
    }

    public function test_admin_relationship_is_nullable(): void
    {
        $transaction = CreditTransaction::factory()->create(['admin_id' => null]);
        $this->assertNull($transaction->admin);
    }

    public function test_transaction_belongs_to_correct_user(): void
    {
        $user = User::factory()->create();
        $transaction = CreditTransaction::factory()->create(['user_id' => $user->id]);

        $this->assertEquals($user->id, $transaction->user->id);
    }

    public function test_transaction_with_admin_belongs_to_correct_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $transaction = CreditTransaction::factory()->create(['admin_id' => $admin->id]);

        $this->assertEquals($admin->id, $transaction->admin->id);
    }
}
