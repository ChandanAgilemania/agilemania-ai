<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => 'free',
            'credits' => 5,
            'provider' => null,
            'provider_id' => null,
            'avatar' => null,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin', 'credits' => 999999]);
    }

    public function pro(): static
    {
        return $this->state(fn () => ['role' => 'pro', 'credits' => 50]);
    }

    public function proPlus(): static
    {
        return $this->state(fn () => ['role' => 'pro_plus', 'credits' => 100]);
    }

    public function elite(): static
    {
        return $this->state(fn () => ['role' => 'elite', 'credits' => 500]);
    }

    public function paid(): static
    {
        return $this->pro();
    }

    public function withGoogle(): static
    {
        return $this->state(fn () => ['provider' => 'google', 'provider_id' => fake()->uuid()]);
    }

    public function withLinkedin(): static
    {
        return $this->state(fn () => ['provider' => 'linkedin', 'provider_id' => fake()->uuid()]);
    }
}
