<?php

namespace App\Console\Commands;

use App\Services\ConsentTermRecipeService;
use App\Services\SiteContentService;
use Illuminate\Console\Command;

/**
 * Textos legales, community y políticas (SiteContentService) y términos de los formularios (ConsentTermRecipeService),
 * de database/recipes a la web y al revés.
 *
 *   php artisan app:site-content              crea lo que falte; no toca lo que ya existe
 *   php artisan app:site-content --overwrite  sustituye también lo editado en la web (queda en sus versiones)
 *   php artisan app:site-content --export     guarda en database/recipes lo que hay en la web, para subirlo a git
 */
class SiteContent extends Command
{
    protected $signature = 'app:site-content
        {--overwrite : Sustituye también los textos que ya existen}
        {--export : Copia los textos de la web a database/recipes}
        {--force : No pide confirmación al sobrescribir}';

    protected $description = 'Crea o exporta los textos legales, community, las políticas y los términos de los formularios';

    public function handle(SiteContentService $content, ConsentTermRecipeService $terms): int
    {
        if ($this->option('export')) {
            $this->info('Guardado en database/recipes: ' . implode(', ', $content->export()));
            $this->info("Términos de los formularios guardados: {$terms->export()}");

            return self::SUCCESS;
        }

        $overwrite = (bool) $this->option('overwrite');

        if ($overwrite && ! $this->option('force') && ! $this->confirm('Se sustituirán los textos editados en la web. ¿Continuar?')) {
            return self::FAILURE;
        }

        $result = $content->install(overwrite: $overwrite);

        $this->info('Creadas: ' . (implode(', ', $result['created']) ?: 'ninguna'));
        $this->info('Actualizadas: ' . (implode(', ', $result['updated']) ?: 'ninguna'));
        $this->line('Sin tocar: ' . count($result['kept']));

        $consent = $terms->install(overwrite: $overwrite);
        $this->info('Términos de los formularios creados: ' . (implode(', ', $consent['created']) ?: 'ninguno'));
        $this->info('Términos de los formularios sustituidos: ' . (implode(', ', $consent['replaced']) ?: 'ninguno'));

        return self::SUCCESS;
    }
}
