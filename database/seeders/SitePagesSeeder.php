<?php

namespace Database\Seeders;

use App\Enums\PostType;
use App\Services\SiteContentService;
use Illuminate\Database\Seeder;

/**
 * Páginas fijas del sitio a partir de database/recipes (SiteContentService): community y las 5 legales
 * (pie de página, prop compartida `terms`). Solo crea lo que falta: lo editado en la web no se toca.
 *
 * Necesita un administrador (php artisan app:create-user): las páginas se asocian al primero.
 * Los code de legality deben coincidir con el whereIn de la ruta legality.show.
 */
class SitePagesSeeder extends Seeder
{
    public function run(SiteContentService $content): void
    {
        $result = $content->install(PostType::sitePages());

        $this->command?->info('Páginas del sitio: ' . count($result['created']) . ' creadas · ' . count($result['kept']) . ' sin tocar');
    }
}
