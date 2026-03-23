<?php

namespace Tests\Unit\Services;

use App\Exceptions\InsufficientCreditsException;
use App\Models\CreditTransaction;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditServiceTest extends TestCase
{
    use RefreshDatabase;

    private CreditService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new CreditService();
    }

    /**
     * Test deduct reduces user credits and creates a transaction record.
     */
    public function test_deduct_reduces_credits_and_creates_transaction(): void
    {
        // Arrange - factory creates user with 5 credits by default
        $user = User::factory()->create(['credits' => 5]);

        // Act
        $transaction = $this->service->deduct($user, 1, 'Evaluation report download');

        // Assert - credits reduced
        $user->refresh();
        $this->assertEquals(4, $user->credits);

        // Assert - transaction created
        $this->assertInstanceOf(CreditTransaction::class, $transaction);
        $this->assertEquals($user->id, $transaction->user_id);
        $this->assertEquals(-1, $transaction->amount);
        $this->assertEquals(4, $transaction->balance_after);
        $this->assertEquals('usage', $transaction->type);
        $this->assertEquals('Evaluation report download', $transaction->description);

        // Assert - transaction persisted in DB
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'amount' => -1,
            'balance_after' => 4,
            'type' => 'usage',
        ]);
    }

    /**
     * Test deduct with multiple credits reduces the correct amount.
     */
    public function test_deduct_reduces_multiple_credits_correctly(): void
    {
        $user = User::factory()->create(['credits' => 10]);

        $transaction = $this->service->deduct($user, 3, 'Full packet download');

        $user->refresh();
        $this->assertEquals(7, $user->credits);
        $this->assertEquals(-3, $transaction->amount);
        $this->assertEquals(7, $transaction->balance_after);
    }

    /**
     * Test deduct throws InsufficientCreditsException when user has zero credits.
     */
    public function test_deduct_throws_exception_when_no_credits(): void
    {
        $user = User::factory()->create(['credits' => 0]);

        $this->expectException(InsufficientCreditsException::class);

        $this->service->deduct($user, 1, 'Should fail');
    }

    /**
     * Test deduct throws InsufficientCreditsException when user has fewer credits than required.
     */
    public function test_deduct_throws_exception_when_insufficient_credits(): void
    {
        $user = User::factory()->create(['credits' => 2]);

        try {
            $this->service->deduct($user, 5, 'Should fail');
            $this->fail('Expected InsufficientCreditsException was not thrown');
        } catch (InsufficientCreditsException $e) {
            $this->assertEquals(2, $e->getCreditsAvailable());
            $this->assertEquals(5, $e->getCreditsRequired());
            $this->assertStringContainsString('Insufficient credits', $e->getMessage());
        }

        // Credits should remain unchanged after failed deduction
        $user->refresh();
        $this->assertEquals(2, $user->credits);

        // No transaction should have been created
        $this->assertDatabaseMissing('credit_transactions', [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Test deduct reduces credits to exactly zero when deducting all remaining credits.
     */
    public function test_deduct_can_reduce_credits_to_zero(): void
    {
        $user = User::factory()->create(['credits' => 3]);

        $transaction = $this->service->deduct($user, 3, 'Use all credits');

        $user->refresh();
        $this->assertEquals(0, $user->credits);
        $this->assertEquals(0, $transaction->balance_after);
    }

    /**
     * Test hasCredits returns true when user has sufficient credits.
     */
    public function test_has_credits_returns_true_when_sufficient(): void
    {
        $user = User::factory()->create(['credits' => 5]);

        $this->assertTrue($this->service->hasCredits($user, 1));
        $this->assertTrue($this->service->hasCredits($user, 5));
    }

    /**
     * Test hasCredits returns false when user has insufficient credits.
     */
    public function test_has_credits_returns_false_when_insufficient(): void
    {
        $user = User::factory()->create(['credits' => 2]);

        $this->assertFalse($this->service->hasCredits($user, 3));
        $this->assertFalse($this->service->hasCredits($user, 100));
    }

    /**
     * Test hasCredits returns true when credits exactly match required amount.
     */
    public function test_has_credits_returns_true_when_exactly_matching(): void
    {
        $user = User::factory()->create(['credits' => 5]);

        $this->assertTrue($this->service->hasCredits($user, 5));
    }

    /**
     * Test hasCredits returns false when user has zero credits.
     */
    public function test_has_credits_returns_false_when_zero_credits(): void
    {
        $user = User::factory()->create(['credits' => 0]);

        $this->assertFalse($this->service->hasCredits($user, 1));
    }

    /**
     * Test hasCredits with default amount (1 credit).
     */
    public function test_has_credits_default_amount_is_one(): void
    {
        $userWithCredits = User::factory()->create(['credits' => 1]);
        $userWithoutCredits = User::factory()->create(['credits' => 0]);

        $this->assertTrue($this->service->hasCredits($userWithCredits));
        $this->assertFalse($this->service->hasCredits($userWithoutCredits));
    }

    /**
     * Test multiple sequential deductions create separate transactions.
     */
    public function test_multiple_deductions_create_separate_transactions(): void
    {
        $user = User::factory()->create(['credits' => 10]);

        $tx1 = $this->service->deduct($user, 2, 'First deduction');
        $tx2 = $this->service->deduct($user, 3, 'Second deduction');

        $user->refresh();
        $this->assertEquals(5, $user->credits);

        $this->assertEquals(-2, $tx1->amount);
        $this->assertEquals(8, $tx1->balance_after);

        $this->assertEquals(-3, $tx2->amount);
        $this->assertEquals(5, $tx2->balance_after);

        $this->assertEquals(2, CreditTransaction::where('user_id', $user->id)->count());
    }
}
