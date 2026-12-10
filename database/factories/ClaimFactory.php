<?php

namespace Database\Factories;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Reclamaciones de posts e imágenes. Por defecto: reclamante sin cuenta y sin verificar
 * (Claim::booted le pone token y pending_verification).
 *
 * Los posts y las imágenes reclamados se adjuntan aparte (ClaimSeeder).
 *
 * @extends Factory<Claim>
 */
class ClaimFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'social_proof_url' => collect(['https://x.com/', 'https://instagram.com/', 'https://www.artstation.com/'])
                ->random(fake()->numberBetween(1, 2))
                ->map(fn($base) => $base . fake()->userName())
                ->values()
                ->all(),
            'message' => fake()->paragraphs(2, true),
        ];
    }

    /** Email verificado: esperando revisión */
    public function underReview(): static
    {
        return $this->state(fn() => ['status' => ClaimStatus::UnderReview, 'email_verified_at' => now()])
            ->afterMaking(fn(Claim $claim) => $claim->forceFill(['status' => ClaimStatus::UnderReview, 'email_verified_at' => now()]));
    }

    /** Sin verificar y con el enlace caducado */
    public function expired(): static
    {
        return $this->afterCreating(fn(Claim $claim) => $claim->forceFill(['verification_token_expires_at' => now()->subDay()])->save());
    }

    /** Ya resuelta por un administrador */
    public function resolved(ClaimStatus $status, User $admin): static
    {
        return $this->underReview()->afterCreating(function (Claim $claim) use ($status, $admin) {
            $notes = fake()->sentence();
            $status === ClaimStatus::Approved ? $claim->approve($admin, $notes) : $claim->reject($admin, $notes);
        });
    }
}
