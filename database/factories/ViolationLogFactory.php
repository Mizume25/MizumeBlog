<?php

namespace Database\Factories;

use App\Enums\ViolationType;
use App\Models\Post;
use App\Models\User;
use App\Models\ViolationLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ViolationLog>
 */
class ViolationLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(ViolationType::cases());

        return [
            'action' => $type,
            'severity' => $type->severity(),
            'attempts_count' => fake()->numberBetween(1, 5),
            'post_id' => Post::factory(),
            'user_id' => User::factory()->editor(),
            'expires_at' => now()->addMonths((int) config('strikes.expires_months')),
        ];
    }

    /** Falta de un tipo concreto (la gravedad sale del tipo). */
    public function ofType(ViolationType $type): static
    {
        return $this->state(fn (array $attributes) => [
            'action' => $type,
            'severity' => $type->severity(),
        ]);
    }

    /** Falta ya caducada. */
    public function expired(int $daysAgo = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subDays($daysAgo),
        ]);
    }

    /** Violación sin post asociado (post_id es nullable). */
    public function withoutPost(): static
    {
        return $this->state(fn (array $attributes) => [
            'post_id' => null,
        ]);
    }

    /** Registro antiguo, fuera de scopeRecent(24). */
    public function old(int $hours = 48): static
    {
        return $this->state(fn (array $attributes) => [
            'created_at' => now()->subHours($hours),
            'updated_at' => now()->subHours($hours),
        ]);
    }
}
