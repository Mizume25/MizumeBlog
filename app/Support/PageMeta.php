<?php

namespace App\Support;

use App\Models\Author;
use App\Models\Post;
use App\Models\Work;
use App\Services\MarkdownService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Título, descripción e imagen de una página para buscadores y vistas previas al compartir.
 * Las escribe app.blade.php: muchos bots no ejecutan JavaScript, así que no basta con <Head> de React.
 *
 * - Obra, post y autor: el controlador la envía con withViewData('meta', fn () => PageMeta::for…()).
 * - Las demás páginas: textos de lang/{es,en}/meta.php según el nombre de la ruta o, si no tiene, los generales.
 *
 * La imagen es siempre una card de 1200 × 630 (ShareCard): la de la obra, post o autor, o la general.
 *
 * Contenido para adultos: siempre los textos y la card generales, sin título, sinopsis ni portada.
 */
final readonly class PageMeta
{
    /** Los buscadores cortan sobre los 155-160 caracteres */
    private const int DESCRIPTION_LENGTH = 155;

    private function __construct(
        public string $title,
        public string $description,
        public string $image,
        public string $type = 'website',
    ) {}

    public static function forWork(Work $work): self
    {
        return $work->is_adult
            ? self::default()
            : self::make($work->title, [$work->sinopsi], $work);
    }

    public static function forPost(Post $post, Work $work): self
    {
        return $work->is_adult
            ? self::default()
            : self::make(
                $post->title,
                [$post->description, fn() => app(MarkdownService::class)->excerpt($post)],
                $post,
                'article',
            );
    }

    public static function forAuthor(Author $author): self
    {
        return $author->hasAdultWorks()
            ? self::default()
            : self::make($author->display_name, [$author->description], $author, 'profile');
    }

    public static function forRequest(Request $request): self
    {
        $page = trans('meta.pages')[$request->route()?->getName()] ?? null;

        return $page ? self::make($page['title'], [$page['description']]) : self::default();
    }

    public function documentTitle(): string
    {
        $app = config('app.name');

        return $this->title === $app ? $app : "{$this->title} - {$app}";
    }

    public static function canonical(Request $request): string
    {
        $page = $request->integer('page');
        $path = trim($request->path(), '/');

        return rtrim(config('app.url'), '/') . ($path === '' ? '/' : "/{$path}") . ($page > 1 ? "?page={$page}" : '');
    }

    private static function default(): self
    {
        return self::make(config('app.name'), []);
    }

    /**
     * @param array<string|\Closure|null> $descriptions Por orden de preferencia: se usa la primera con texto
     */
    private static function make(?string $title, array $descriptions, Work|Post|Author|null $model = null, string $type = 'website'): self
    {
        $markdown = app(MarkdownService::class);
        $description = '';

        foreach ([...$descriptions, __('meta.default')] as $candidate) {
            if (($description = $markdown->plainText((string) value($candidate))) !== '') {
                break;
            }
        }

        return new self(
            title: $title ?: config('app.name'),
            description: Str::limit($description, self::DESCRIPTION_LENGTH, '…', preserveWords: true),
            image: (($model ? ShareCard::for($model) : null) ?? ShareCard::site())->url(),
            type: $type,
        );
    }
}
