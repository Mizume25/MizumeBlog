<?php

namespace Database\Factories;

use App\Models\BannedUser;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;
/**
 * Por defecto: baneo permanente puesto por un administrador.
 *
 * @extends Factory<BannedUser>
 */
class BannedUserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'ip_address' => fake()->ipv4(),
            'reason' => fake()->sentence(10),
            'banned_by' => User::factory()->admin(),
            'expires_at' => null,
        ];
    }

    /** Banea el email (e IP opcional) de un usuario existente. */
    public function forUser(User $user, ?string $ip = null): static
    {
        return $this->state(fn (array $attributes) => [
            'email' => $user->email,
            'ip_address' => $ip ?? $attributes['ip_address'],
        ]);
    }

    /** Baneo automático: sin administrador y sin IP. */
    public function automatic(): static
    {
        return $this->state(fn (array $attributes) => [
            'banned_by' => null,
            'ip_address' => null,
        ]);
    }

    /** Baneo temporal que acaba dentro de $days días. */
    public function temporary(int $days = 7): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->addDays($days),
        ]);
    }

    /** Baneo que ya acabó. */
    public function expired(int $daysAgo = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subDays($daysAgo),
        ]);
    }

    public function ipv6(): static
    {
        return $this->state(fn (array $attributes) => [
            'ip_address' => fake()->ipv6(),
        ]);
    }
}
