<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\PostType;
use App\Models\Post;
use App\Services\MarkdownService;
use App\Services\PostGalleryService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;

/**
 * Guardar el contenido de un post desde el editor (usePostEditor): posts de obra, biografías y páginas del sitio.
 * Los datos llegan validados por PostContentRequest.
 */
trait SavesPostContent
{
    /** Un texto que pierde más de la mitad suele ser un fallo: a partir de esta longitud se pide confirmación */
    private const SHRINK_FROM = 500;

    /**
     * Escribe el contenido y devuelve su versión nueva.
     *
     * 409 si el archivo ha cambiado desde que se cargó, con la versión actual para compararla.
     * 428 si el texto es mucho más corto que el guardado y no se ha confirmado (confirm_short).
     *
     * @param array{content: string, locale: string, version: string, confirm_short?: bool} $data
     */
    private function writePostContent(MarkdownService $markdown, Post $post, array $data): string
    {
        $locale = $data['locale'];

        if (! ($data['confirm_short'] ?? false) && $this->shrinks($markdown, $post, $data)) {
            $this->stop(['message' => __('entities.posts.content_short')], 428);
        }

        $content = $post->type === PostType::Legality ? $this->datedToday($data['content'], $locale) : $data['content'];

        $version = $markdown->save($post, $locale, $content, $data['version']);

        if ($version === null) {
            $current = $markdown->source($post, $locale);

            $this->stop([
                'message' => __('entities.posts.content_conflict'),
                'current' => ['content' => $current['content'], 'version' => $current['version']],
            ], 409);
        }

        app(PostGalleryService::class)->releaseUnused($post);

        // "Última edición" del taller: el contenido está en disco, no en la fila del post
        $post->touch();

        return $version;
    }

    /** Mensaje en el idioma de la interfaz (cookie lang); la versión guardada puede ser otra */
    private function contentSaved(Post $post, string $locale, string $version): JsonResponse
    {
        return response()->json([
            'version' => $version,
            'message' => __('entities.posts.content', [
                'title'    => $post->title,
                'language' => __("entities.posts.languages.{$locale}"),
            ]),
        ]);
    }

    private function shrinks(MarkdownService $markdown, Post $post, array $data): bool
    {
        // Con una versión antigua manda el conflicto (409)
        if ($markdown->source($post, $data['locale'])['version'] !== $data['version']) {
            return false;
        }

        $before = $markdown->textLength($markdown->raw($post)[$data['locale']] ?? '');

        return $before >= self::SHRINK_FROM && $markdown->textLength($data['content']) < $before / 2;
    }

    /** Textos legales: «Última actualización» pasa a ser hoy */
    private function datedToday(string $content, string $locale): string
    {
        $date = now()->locale($locale)->translatedFormat($locale === 'es' ? 'j \d\e F \d\e Y' : 'j F Y');

        return preg_replace('/^(\*\*(?:Última actualización|Last updated):\*\*).*$/mu', '$1 ' . $date, $content) ?? $content;
    }

    /** Corta la petición. Excepción y no return: dentro de RevisionService::record deshace el ticket */
    private function stop(array $body, int $status): never
    {
        throw new HttpResponseException(response()->json($body, $status));
    }
}
