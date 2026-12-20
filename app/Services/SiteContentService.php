<?php

namespace App\Services;

use App\Enums\PolicyAudience;
use App\Enums\PostType;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Textos del sitio (community, legales y políticas) entre la receta, que va en git, y la web.
 *
 *   database/recipes/default.json                    → pages[]: type, code, title, description, audience
 *   database/recipes/content/{code}/content_{es,en}.md → su texto en cada idioma
 *
 * Lo editado en la web manda: install() solo crea lo que falta, salvo que se pida sobrescribir.
 */
class SiteContentService
{
    private const RECIPE = 'default.json';

    public function __construct(
        private MarkdownService $markdown,
        private ?string $root = null,
    ) {
        $this->root ??= database_path('recipes');
    }

    /**
     * Crea los posts y los textos que falten, a nombre del primer administrador.
     *
     * @param PostType[]|null $types     Solo estos tipos; null = todos
     * @param bool            $overwrite Sustituye también lo que ya existe. El texto anterior queda en sus versiones
     * @return array{created: string[], updated: string[], kept: string[]} Códigos de página
     */
    public function install(?array $types = null, bool $overwrite = false): array
    {
        // Antes de escribir nada
        $admin = User::primaryAdminOrFail();
        $result = ['created' => [], 'updated' => [], 'kept' => []];

        foreach ($this->recipe() as $page) {
            $type = PostType::from($page['type']);

            if ($types !== null && ! in_array($type, $types, true)) {
                continue;
            }

            // withTrashed: una política borrada a propósito no vuelve
            $post = Post::withTrashed()->firstOrNew(['code' => $page['code']]);
            $exists = $post->exists;

            if (! $exists || ($overwrite && ! $post->trashed())) {
                $this->fill($post, $page, $type, $admin);
            }

            $written = $post->trashed() ? false : $this->writeTexts($post, $overwrite);

            $result[match (true) {
                ! $exists             => 'created',
                $written || $overwrite => 'updated',
                default               => 'kept',
            }][] = $post->code;
        }

        Post::forgetLegalityCache();

        return $result;
    }

    /**
     * Al revés: guarda en la receta lo que hay en la web, para subirlo a git. Incluye las políticas
     * creadas en el backoffice; las de la papelera se quitan.
     *
     * @return string[] Códigos exportados
     */
    public function export(): array
    {
        $posts = Post::query()
            ->whereIn('type', [...PostType::sitePages(), PostType::Policy])
            ->whereNotNull('code')
            ->get();

        // El orden de la receta se conserva; lo nuevo, al final
        $order = array_flip(array_column($this->recipe(), 'code'));
        $posts = $posts->sortBy(fn(Post $post) => [$order[$post->code] ?? PHP_INT_MAX, $post->id])->values();

        foreach ($posts as $post) {
            foreach ($this->markdown->raw($post) as $locale => $content) {
                if ($content !== null) {
                    File::ensureDirectoryExists($this->folder($post->code));
                    File::put($this->textPath($post->code, $locale), $content);
                }
            }
        }

        File::put("{$this->root}/" . self::RECIPE, json_encode([
            'pages' => $posts->map(fn(Post $post) => array_filter([
                'type'        => $post->type->value,
                'code'        => $post->code,
                'title'       => $post->getTranslations('title'),
                'description' => (object) $post->getTranslations('description'),
                'audience'    => $post->audience?->value,
            ]))->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");

        return $posts->pluck('code')->all();
    }

    /** @return array<int, array{type: string, code: string, title: array<string, string>, description?: array<string, string>, audience?: string}> */
    private function recipe(): array
    {
        $path = "{$this->root}/" . self::RECIPE;

        if (! is_file($path)) {
            throw new RuntimeException("No existe la receta {$path}");
        }

        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR)['pages'] ?? [];
    }

    private function fill(Post $post, array $page, PostType $type, User $admin): void
    {
        $post->type = $type;
        $post->user_id ??= $admin->id;
        $post->publish_date ??= now()->toDateString();
        $post->audience = $type === PostType::Policy ? PolicyAudience::from($page['audience']) : null;
        $post->setTranslations('title', $page['title']);
        $post->setTranslations('description', array_filter($page['description'] ?? []));
        $post->save();
    }

    /** @return bool Si ha escrito algún idioma */
    private function writeTexts(Post $post, bool $overwrite): bool
    {
        $written = false;

        foreach ($this->markdown->raw($post) as $locale => $current) {
            $path = $this->textPath($post->code, $locale);

            if (! is_file($path)) {
                // Una política creada en el backoffice puede estar en un solo idioma; las páginas del sitio, no
                if ($post->type !== PostType::Policy) {
                    throw new RuntimeException("Falta {$path}");
                }

                continue;
            }

            $text = str_replace("\r\n", "\n", file_get_contents($path));

            if ($current !== null && (! $overwrite || $current === $text)) {
                continue;
            }

            $this->markdown->import($post, $locale, $text);
            $written = true;
        }

        return $written;
    }

    private function folder(string $code): string
    {
        return "{$this->root}/content/{$code}";
    }

    private function textPath(string $code, string $locale): string
    {
        return $this->folder($code) . "/content_{$locale}.md";
    }
}
