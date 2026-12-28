<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Versiones anteriores del contenido de un post, por idioma: se guarda la que había antes de cada cambio.
 *
 *   storage/app/private/history/{id}-{code}/{locale}/{Ymd-His-u}.md
 *
 * El autor las recupera desde el editor (PostContentController::versions). Solo se conservan las últimas.
 */
class ContentHistoryService
{
    private const DISK = 'local';

    /** Versiones que se conservan por idioma */
    public const KEEP = 5;

    private const NAME_FORMAT = 'Ymd-His-u';

    /** Guarda $content como versión anterior y borra las que sobran. Un texto vacío o ya guardado no cuenta */
    public function keep(Post $post, string $locale, ?string $content): void
    {
        if ($content === null || trim($content) === '') {
            return;
        }

        $disk = Storage::disk(self::DISK);
        $files = $this->files($post, $locale);

        if ($files !== [] && $disk->get($files[0]) === $content) {
            return;
        }

        $disk->put($this->directory($post, $locale) . '/' . now()->format(self::NAME_FORMAT) . '.md', $content);

        foreach (array_slice($this->files($post, $locale), self::KEEP) as $old) {
            $disk->delete($old);
        }
    }

    /**
     * Versiones anteriores, la más reciente primero.
     *
     * @return array<int, array{id: string, saved_at: string, content: string}>
     */
    public function all(Post $post, string $locale): array
    {
        $disk = Storage::disk(self::DISK);

        return array_map(function (string $path) use ($disk) {
            $name = basename($path, '.md');

            return [
                'id'       => $name,
                'saved_at' => Carbon::createFromFormat(self::NAME_FORMAT, $name)->toIso8601String(),
                'content'  => (string) $disk->get($path),
            ];
        }, $this->files($post, $locale));
    }

    /**
     * Cambia el texto de las versiones guardadas (p. ej. el nombre nuevo de una imagen reemplazada).
     *
     * @param callable(string): string $rewrite
     */
    public function rewrite(Post $post, string $locale, callable $rewrite): void
    {
        $disk = Storage::disk(self::DISK);

        foreach ($this->files($post, $locale) as $path) {
            $content = (string) $disk->get($path);
            $new = $rewrite($content);

            if ($new !== $content) {
                $disk->put($path, $new);
            }
        }
    }

    /** @return string[] Rutas, la más reciente primero */
    private function files(Post $post, string $locale): array
    {
        $files = array_filter(
            Storage::disk(self::DISK)->files($this->directory($post, $locale)),
            fn(string $path) => preg_match('#/\d{8}-\d{6}-\d{6}\.md$#', $path) === 1,
        );

        rsort($files);

        return array_values($files);
    }

    private function directory(Post $post, string $locale): string
    {
        return $this->folder($post) . "/{$locale}";
    }

    /** Carpeta del historial de un post, con todos sus idiomas */
    public function folder(Post $post): string
    {
        return "history/{$post->id}-{$post->code}";
    }
}
