<?php

namespace Database\Seeders;

use App\Enums\PostType;
use App\Services\SiteContentService;
use Illuminate\Database\Seeder;

/**
 * Políticas de la app a partir de database/recipes (SiteContentService).
 * Solo crea las que faltan: lo editado desde el backoffice no se toca. Para sustituirlo: app:site-content --overwrite.
 * Necesita un administrador (php artisan app:create-user).
 */
class PolicySeeder extends Seeder
{
    public function run(SiteContentService $content): void
    {
        $result = $content->install([PostType::Policy]);

        $this->command?->info('Políticas: ' . count($result['created']) . ' creadas · ' . count($result['kept']) . ' sin tocar');
    }
}
