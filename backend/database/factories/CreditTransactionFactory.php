<?php

namespace Database\Factories;

use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CreditTransaction>
 */
class CreditTransactionFactory extends Factory
{
    protected $model = CreditTransaction::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'amount' => fake()->numberBetween(-10, 50),
            'balance_after' => fake()->numberBetween(0, 100),
            'type' => fake()->randomElement(['initial', 'usage', 'admin_grant', 'upgrade', 'refund']),
            'description' => fake()->sentence(),
            'admin_id' => null,
        ];
    }

    public function usage(): static
    {
        return $this->state(fn () => [
            'amount' => -1,
            'type' => 'usage',
        ]);
    }

    public function adminGrant(): static
    {
        return $this->state(fn () => [
            'type' => 'admin_grant',
            'admin_id' => User::factory()->admin(),
        ]);
    }

    public function initial(): static
    {
        return $this->state(fn () => [
            'amount' => User::DEFAULT_FREE_CREDITS,
            'balance_after' => User::DEFAULT_FREE_CREDITS,
            'type' => 'initial',
            'description' => 'Welcome credits on signup',
        ]);
    }
}
