<?php

namespace App\Console\Commands;

use App\Enums\PostType;
use App\Models\Author;
use App\Models\Post;
use App\Models\Work;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * public/sitemap.xml: las páginas públicas que un buscador puede indexar, tal como las ve un invitado.
 *
 *   php artisan sitemap:generate
 *
 * Se regenera cada día (routes/console.php). Las URL salen de APP_URL: en producción debe ser el dominio real.
 *
 * Fuera: el contenido para adultos (sus páginas son noindex y piden edad), los borradores, lo borrado,
 * los formularios (reclamaciones, solicitud de editor, reportes) y las pestañas de un post (comentarios).
 * El idioma va en una cookie, no en la URL: cada página sale una sola vez.
 */
class GenerateSiteMap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Genera public/sitemap.xml con las páginas públicas';

    /** Listados y páginas fijas: [ruta, prioridad, frecuencia de cambio] */
    private const array PAGES = [
        ['main',           1.0, Url::CHANGE_FREQUENCY_DAILY],
        ['works.index',    0.9, Url::CHANGE_FREQUENCY_DAILY],
        ['authors.index',  0.8, Url::CHANGE_FREQUENCY_WEEKLY],
        ['posts.index',    0.8, Url::CHANGE_FREQUENCY_DAILY],
        ['community',      0.6, Url::CHANGE_FREQUENCY_MONTHLY],
        ['policies.index', 0.4, Url::CHANGE_FREQUENCY_MONTHLY],
        ['credits',        0.3, Url::CHANGE_FREQUENCY_MONTHLY],
    ];

    public function handle(): int
    {
        $sitemap = Sitemap::create();
        $total = 0;

        $add = function (string $url, float $priority, string $frequency, ?Carbon $modified = null) use ($sitemap, &$total) {
            $tag = Url::create($url)->setPriority($priority)->setChangeFrequency($frequency);
            $sitemap->add($modified ? $tag->setLastModificationDate($modified) : $tag);
            $total++;
        };

        foreach (self::PAGES as [$route, $priority, $frequency]) {
            $add(route($route), $priority, $frequency);
        }

        // Textos legales y políticas publicadas para todos (las de editores, no)
        Post::ofType(PostType::Legality)->publishPosts()->select(['id', 'code', 'updated_at'])
            ->lazyById()
            ->each(fn(Post $post) => $add(route('legality.show', $post->code), 0.3, Url::CHANGE_FREQUENCY_YEARLY, $post->updated_at));

        Post::policiesFor(null)->publishPosts()->select(['id', 'code', 'updated_at'])
            ->lazyById()
            ->each(fn(Post $post) => $add(route('policies.show', $post->code), 0.3, Url::CHANGE_FREQUENCY_YEARLY, $post->updated_at));

        // Obras y autores que un invitado puede abrir
        Work::forEveryone()->select(['id', 'slug', 'updated_at'])
            ->lazyById()
            ->each(fn(Work $work) => $add(route('works.show', $work), 0.7, Url::CHANGE_FREQUENCY_WEEKLY, $work->updated_at));

        Author::visibleTo(null)->select(['id', 'slug', 'updated_at'])
            ->lazyById()
            ->each(fn(Author $author) => $add(route('authors.show', $author), 0.6, Url::CHANGE_FREQUENCY_MONTHLY, $author->updated_at));

        // Artículos publicados de obras visibles. whereHas: la obra no está en la papelera
        Post::articles()->publishPosts()->visibleTo(null)
            ->whereHas('work')
            ->with('work:id,slug')
            ->select(['id', 'work_id', 'updated_at'])
            ->lazyById()
            ->each(fn(Post $post) => $add(route('works.posts.show', [$post->work, $post]), 0.8, Url::CHANGE_FREQUENCY_WEEKLY, $post->updated_at));

        $sitemap->writeToFile(public_path('sitemap.xml'));

        $this->info("Sitemap generado: public/sitemap.xml ({$total} páginas).");

        return self::SUCCESS;
    }
}
