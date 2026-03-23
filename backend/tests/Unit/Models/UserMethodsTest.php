<?php

namespace Tests\Unit\Models;

use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserMethodsTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_admin_returns_true_for_admin_role(): void
    {
        $user = User::factory()->admin()->create();
        $this->assertTrue($user->isAdmin());
    }

    public function test_is_admin_returns_false_for_non_admin_roles(): void
    {
        $free = User::factory()->create(['role' => 'free']);
        $pro = User::factory()->pro()->create();

        $this->assertFalse($free->isAdmin());
        $this->assertFalse($pro->isAdmin());
    }

    public function test_is_paid_tier_returns_true_for_paid_roles(): void
    {
        $pro = User::factory()->pro()->create();
        $proPlus = User::factory()->proPlus()->create();
        $elite = User::factory()->elite()->create();

        $this->assertTrue($pro->isPaidTier());
        $this->assertTrue($proPlus->isPaidTier());
        $this->assertTrue($elite->isPaidTier());

        // isPaid alias should also work
        $this->assertTrue($pro->isPaid());
    }

    public function test_is_paid_tier_returns_false_for_non_paid_roles(): void
    {
        $free = User::factory()->create(['role' => 'free']);
        $admin = User::factory()->admin()->create();

        $this->assertFalse($free->isPaidTier());
        $this->assertFalse($admin->isPaidTier());
    }

    public function test_individual_tier_checks(): void
    {
        $pro = User::factory()->pro()->create();
        $proPlus = User::factory()->proPlus()->create();
        $elite = User::factory()->elite()->create();

        $this->assertTrue($pro->isPro());
        $this->assertFalse($pro->isProPlus());
        $this->assertFalse($pro->isElite());

        $this->assertTrue($proPlus->isProPlus());
        $this->assertFalse($proPlus->isPro());

        $this->assertTrue($elite->isElite());
        $this->assertFalse($elite->isPro());
    }

    public function test_is_free_returns_true_for_free_role(): void
    {
        $user = User::factory()->create(['role' => 'free']);
        $this->assertTrue($user->isFree());
    }

    public function test_is_free_returns_false_for_non_free_roles(): void
    {
        $pro = User::factory()->pro()->create();
        $admin = User::factory()->admin()->create();

        $this->assertFalse($pro->isFree());
        $this->assertFalse($admin->isFree());
    }

    public function test_has_credits_returns_true_when_credits_sufficient(): void
    {
        $user = User::factory()->create(['credits' => 10]);
        $this->assertTrue($user->hasCredits(5));
    }

    public function test_has_credits_returns_false_when_credits_insufficient(): void
    {
        $user = User::factory()->create(['credits' => 2]);
        $this->assertFalse($user->hasCredits(5));
    }

    public function test_has_credits_with_default_amount_of_one(): void
    {
        $user = User::factory()->create(['credits' => 1]);
        $this->assertTrue($user->hasCredits());
    }

    public function test_has_credits_with_exact_amount_returns_true(): void
    {
        $user = User::factory()->create(['credits' => 5]);
        $this->assertTrue($user->hasCredits(5));
    }

    public function test_has_credits_with_zero_credits_returns_false(): void
    {
        $user = User::factory()->create(['credits' => 0]);
        $this->assertFalse($user->hasCredits());
    }

    public function test_credit_transactions_relationship_returns_has_many(): void
    {
        $user = User::factory()->create();
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $user->creditTransactions());
    }

    public function test_credit_transactions_returns_related_transactions(): void
    {
        $user = User::factory()->create();
        CreditTransaction::factory()->count(3)->create(['user_id' => $user->id]);
        CreditTransaction::factory()->create(); // different user

        $this->assertCount(3, $user->creditTransactions);
    }

    public function test_user_constants_are_correct(): void
    {
        $this->assertEquals('free', User::ROLE_FREE);
        $this->assertEquals('pro', User::ROLE_PRO);
        $this->assertEquals('pro_plus', User::ROLE_PRO_PLUS);
        $this->assertEquals('elite', User::ROLE_ELITE);
        $this->assertEquals('admin', User::ROLE_ADMIN);
        $this->assertEquals(5, User::DEFAULT_FREE_CREDITS);
        $this->assertEquals(50, User::DEFAULT_PRO_CREDITS);
        $this->assertEquals(100, User::DEFAULT_PRO_PLUS_CREDITS);
        $this->assertEquals(500, User::DEFAULT_ELITE_CREDITS);
    }
}
