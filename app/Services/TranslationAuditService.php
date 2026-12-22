<?php

namespace App\Services;

use App\Enums\PostType;
use App\Models\AccessibilityReview;
use App\Models\Author;
use App\Models\Post;
use App\Models\Tag;
use App\Models\Work;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Accesibilidad multilenguaje: busca lo que se ve en la web y no está en todos los idiomas (es/en).
 * Solo los campos que importan; los opcionales (fecha, serie, abreviatura, títulos alternativos, detalles…) no.
 *
 * - Obras: título y sinopsis.
 * - Autores: descripción.
 * - Etiquetas: nombre.
 * - Textos del sitio (legales, políticas y community): título y contenido (.md). Los escribe el administrador,
 *   así que deberían estar siempre completos; se revisan igual. Los posts de los editores no: son suyos.
 *
 * Lo borrado (papelera) no cuenta. Una revisión al día (accessibility:translations); ver record().
 */
class TranslationAuditService
{
    /** [modelo, tipo en items, campos traducibles que deben estar en todos los idiomas] */
    private const array ENTITIES = [
        [Work::class,   'work',   ['title', 'sinopsi']],
        [Author::class, 'author', ['description']],
        [Tag::class,    'tag',    ['name']],
    ];

    /** Tipos de post que son textos del sitio */
    private const array SITE_TYPES = [PostType::Legality, PostType::Policy, PostType::Community];

    public function __construct(private MarkdownService $markdown) {}

    /**
     * @return list<array{type: string, id: int, name: string, missing: array<string, string[]>}>
     */
    public function scan(): array
    {
        $items = [];

        foreach (self::ENTITIES as [$model, $type, $fields]) {
            $model::query()->orderBy('id')->chunkById(200, function ($entities) use ($type, $fields, &$items) {
                foreach ($entities as $entity) {
                    $missing = $this->missingFields($entity, $fields);

                    if ($missing !== []) {
                        $items[] = ['type' => $type, 'id' => $entity->id, 'name' => $this->nameOf($entity), 'missing' => $missing];
                    }
                }
            });
        }

        Post::query()->whereIn('type', self::SITE_TYPES)->orderBy('id')->chunkById(100, function ($posts) use (&$items) {
            foreach ($posts as $post) {
                $missing = $this->missingFields($post, ['title']);

                // Contenido: el .md de cada idioma
                $content = array_keys(array_filter($this->markdown->raw($post), fn(?string $text) => trim((string) $text) === ''));
                if ($content !== []) {
                    $missing['content'] = $content;
                }

                if ($missing !== []) {
                    $items[] = ['type' => 'page', 'id' => $post->id, 'name' => $this->nameOf($post), 'missing' => $missing];
                }
            }
        });

        return $items;
    }

    /**
     * La revisión de hoy: cierra las anteriores (la de hoy ya dice lo que sigue faltando) y, si falta algo,
     * crea o actualiza la de hoy. Si no falta nada, no queda ninguna pendiente.
     *
     * @return AccessibilityReview|null null si todo está traducido
     */
    public function record(): ?AccessibilityReview
    {
        $items = $this->scan();
        $today = today();

        return DB::transaction(function () use ($items, $today) {
            AccessibilityReview::pending()->whereDate('reviewed_on', '<', $today)->get()->each->resolve();

            if ($items === []) {
                AccessibilityReview::pending()->whereDate('reviewed_on', $today)->get()->each->resolve();

                return null;
            }

            // Otra pasada el mismo día (a mano) actualiza la de hoy y la vuelve a abrir
            return AccessibilityReview::updateOrCreate(
                ['reviewed_on' => $today->toDateString()],
                ['items' => $items, 'total' => count($items), 'status' => AccessibilityReview::PENDING, 'resolved_by' => null, 'resolved_at' => null],
            );
        });
    }

    /** @return array<string, string[]> Campo => idiomas en los que está vacío */
    private function missingFields(Model $entity, array $fields): array
    {
        $missing = [];

        foreach ($fields as $field) {
            $translations = $entity->getTranslations($field);
            $locales = array_values(array_filter(
                config('app.available_locales'),
                fn(string $locale) => trim((string) ($translations[$locale] ?? '')) === '',
            ));

            if ($locales !== []) {
                $missing[$field] = $locales;
            }
        }

        return $missing;
    }

    /** En el idioma que tenga (el de la web, o el otro si ese falta) */
    private function nameOf(Model $entity): string
    {
        $name = match (true) {
            $entity instanceof Post, $entity instanceof Work => $entity->getTranslation('title', app()->getLocale()),
            $entity instanceof Tag                           => $entity->getTranslation('name', app()->getLocale()),
            $entity instanceof Author                        => $entity->display_name,
        };

        return filled($name) ? (string) $name : "#{$entity->id}";
    }
}
