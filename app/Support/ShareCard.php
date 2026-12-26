<?php

namespace App\Support;

use App\Models\Author;
use App\Models\Media;
use App\Models\Post;
use App\Models\Work;

/**
 * Lo que se ve en la card de una página al compartirla (la dibuja App\Services\ShareCardService).
 *
 * Solo lo que puede ver un invitado: lo de adultos y lo no publicado no tiene card propia (for() devuelve null)
 * y se comparte con la general, site().
 */
final readonly class ShareCard
{
    /** Tipos con card propia. Van en la URL */
    public const array TYPES = ['work', 'post', 'author'];

    private function __construct(
        public string $type,
        public int $id,
        /** Línea pequeña sobre el título */
        public string $label,
        public string $title,
        public ?string $byline = null,
        /** Portada o foto guardada en el sitio. null: la tortuga */
        public ?Media $image = null,
    ) {}

    public static function site(): self
    {
        return new self('site', 0, __('meta.card.site'), config('app.name'), __('meta.card.tagline'));
    }

    public static function for(Work|Post|Author $model): ?self
    {
        return match (true) {
            $model instanceof Work => self::work($model),
            $model instanceof Post => self::post($model),
            default                => self::author($model),
        };
    }

    public static function find(string $type, int $id): ?self
    {
        $model = match ($type) {
            'work'   => Work::find($id),
            'post'   => Post::find($id),
            'author' => Author::find($id),
            default  => null,
        };

        return $model ? self::for($model) : null;
    }

    private static function work(Work $work): ?self
    {
        if ($work->is_adult) {
            return null;
        }

        $authors = $work->authors()->get()->map(fn(Author $author) => $author->display_name)->filter()->join(', ');

        return new self('work', $work->id, __("filters.works.mediums.{$work->medium->value}"), $work->title, $authors ?: null, self::image($work, 'cover'));
    }

    private static function post(Post $post): ?self
    {
        $work = $post->work;

        // isAdult() además de isVisibleTo(): con el contenido para adultos apagado tampoco se enseña
        if (! $work || $post->isAdult() || ! $post->isVisibleTo(null)) {
            return null;
        }

        $name = $post->user?->name;

        return new self('post', $post->id, $work->title, $post->title, $name ? __('meta.card.by', ['name' => $name]) : null, self::image($work, 'cover'));
    }

    private static function author(Author $author): ?self
    {
        if ($author->hasAdultWorks() || ! $author->article?->isVisibleTo(null)) {
            return null;
        }

        return new self('author', $author->id, __('meta.card.author'), $author->display_name, null, self::image($author, 'profile'));
    }

    private static function image(Work|Author $model, string $collection): ?Media
    {
        $media = $model->getFirstMedia($collection);

        return $media instanceof Media && ! $media->isPlaceholder() ? $media : null;
    }

    public function version(): string
    {
        return substr(hash('sha256', json_encode([
            $this->label, $this->title, $this->byline, $this->image?->id, $this->image?->updated_at?->timestamp,
        ])), 0, 12);
    }

    public function url(): string
    {
        $locale = app()->getLocale();

        $path = $this->type === 'site'
            ? route('cards.site', ['locale' => $locale, 'v' => $this->version()], false)
            : route('cards.show', ['type' => $this->type, 'id' => $this->id, 'locale' => $locale, 'v' => $this->version()], false);

        return rtrim(config('app.url'), '/') . $path;
    }
}
