<?php

namespace Database\Seeders;

use App\Enums\PostType;
use App\Models\Post;
use App\Models\User;
use App\Services\MarkdownService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Políticas de la app a partir de la receta database/recipes/default.json.
 *
 *   policies[] → posts de tipo policies (firstOrNew por code)
 *   content[]  → carpeta de la receta con content_es.md / content_en.md de cada post
 *
 * Borra storage/app/private/policies y lo rehace desde la receta, con la estructura que lee MarkdownService:
 *   policies/{code}/content.md + index.json        (es, idioma base sin sufijo)
 *   policies/{code}/content_en.md + index_en.json  (en)
 *
 * Las políticas que ya no están en la receta se eliminan (su contenido ya no existe en disco).
 * Necesita un administrador (php artisan app:create-user): las políticas se asocian al primero.
 * El user_id de la receta no se usa: es el de la base de datos de la que se exportó.
 * Idempotente: se puede relanzar.
 */
class PolicySeeder extends Seeder
{
    private const DISK = 'local';
    private const ROOT = 'policies';
    private const RECIPE = 'recipes/default.json';

    /** Archivo de la receta por idioma → sufijo en disco (es es el idioma base: sin sufijo) */
    private const LOCALES = [
        'es' => '',
        'en' => '_en',
    ];

    public function __construct(private MarkdownService $markdown) {}

    public function run(): void
    {
        $recipe = $this->recipe();
        // Antes de borrar nada del disco
        $admin = User::primaryAdminOrFail();

        $disk = Storage::disk(self::DISK);
        $disk->deleteDirectory(self::ROOT);

        $folders = collect($recipe['content'] ?? [])->pluck('content', 'post');
        $codes = [];

        foreach ($recipe['policies'] ?? [] as $row) {
            $post = $this->upsert($row, $admin);
            $codes[] = $post->code;

            $folder = $folders[$post->code]
                ?? throw new RuntimeException("PolicySeeder: la política {$post->code} no tiene carpeta en content[]");

            $this->writeContent($disk, $post->code, base_path($folder));
        }

        // Políticas que ya no están en la receta: sin contenido en disco, su página fallaría
        $removed = Post::withTrashed()->policies()->whereNotIn('code', $codes)->get()
            ->each(fn(Post $post) => $post->forceDelete())
            ->count();

        $this->command?->info('Políticas: ' . count($codes) . " creadas desde la receta · {$removed} antiguas eliminadas");
    }

    /** @return array{policies?: array<int, array<string, mixed>>, content?: array<int, array{post: string, content: string}>} */
    private function recipe(): array
    {
        $path = database_path(self::RECIPE);

        if (! is_file($path)) {
            throw new RuntimeException("PolicySeeder: no existe la receta {$path}");
        }

        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    /** Crea o actualiza el post de la política (title/description vienen como JSON {es, en}) */
    private function upsert(array $row, User $admin): Post
    {
        $post = Post::withTrashed()->firstOrNew(['code' => $row['code']]);

        $post->type = PostType::from($row['type'] ?? PostType::Policy->value);
        $post->user_id = $admin->id;
        $post->publish_date = $row['publish_date'] ?? now();
        $post->deleted_at = null;
        $post->setTranslations('title', $this->translations($row['title'] ?? null));
        $post->setTranslations('description', $this->translations($row['description'] ?? null));
        $post->save();

        return $post;
    }

    /** "{\"es\":\"…\",\"en\":\"…\"}" o array → ['es' => …, 'en' => …] */
    private function translations(string|array|null $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        return $value ? json_decode($value, true, flags: JSON_THROW_ON_ERROR) : [];
    }

    /** content_{locale}.md de la receta → policies/{code}/content{suffix}.md + su índice */
    private function writeContent(Filesystem $disk, string $code, string $folder): void
    {
        foreach (self::LOCALES as $locale => $suffix) {
            $source = "{$folder}/content_{$locale}.md";

            if (! is_file($source)) {
                throw new RuntimeException("PolicySeeder: falta {$source}");
            }

            $content = str_replace("\r\n", "\n", file_get_contents($source));

            $disk->put(self::ROOT . "/{$code}/content{$suffix}.md", $content);
            $disk->put(self::ROOT . "/{$code}/index{$suffix}.json", json_encode(
                $this->markdown->extract($content),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            ));
        }
    }
}
