<?php

namespace Database\Seeders;

use App\Enums\ClaimStatus;
use App\Enums\PostType;
use App\Models\Claim;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Reclamaciones de prueba en todos los estados, sobre artículos (de obra o de autor) e imágenes.
 * Va después de MediaSeeder: necesita imágenes.
 */
class ClaimSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::admins()->first();
        $posts = Post::where('type', PostType::Article)->pluck('id');
        $media = Media::pluck('id');

        if (! $admin || $posts->isEmpty()) {
            $this->command?->warn('ClaimSeeder: sin admin o sin artículos, claims omitidas');
            return;
        }

        $claims = collect()
            ->merge(Claim::factory(4)->underReview()->create())
            ->merge(Claim::factory(2)->create())
            ->push(Claim::factory()->expired()->create())
            ->push(Claim::factory()->resolved(ClaimStatus::Approved, $admin)->create())
            ->push(Claim::factory()->resolved(ClaimStatus::Rejected, $admin)->create());

        foreach ($claims as $claim) {
            $claim->posts()->attach($posts->random(min(fake()->numberBetween(1, 2), $posts->count())));

            if ($media->isNotEmpty() && fake()->boolean(60)) {
                $claim->media()->attach($media->random(min(fake()->numberBetween(1, 3), $media->count())));
            }
        }

        $this->command?->info("Claims: {$claims->count()} creadas");
    }
}
