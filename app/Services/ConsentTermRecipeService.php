<?php

namespace App\Services;

use App\Enums\ConsentContext;
use App\Models\ConsentTerm;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Términos de aceptación de los formularios (consent_terms) entre la receta, que va en git, y la web:
 *
 *   database/recipes/consent-terms.json → terms[]: context, position, active, body {es, en}
 *
 * Contenido por defecto que la app necesita: se instala al crear el primer administrador (app:create-user)
 * y con app:site-content. Lo editado en el backoffice manda: install() solo rellena los contextos que no
 * tienen ningún término (si se borró uno a propósito, no vuelve), salvo que se pida sobrescribir.
 */
class ConsentTermRecipeService
{
    private const RECIPE = 'consent-terms.json';

    public function __construct(private ?string $root = null)
    {
        $this->root ??= database_path('recipes');
    }

    /**
     * @param bool $overwrite Sustituye los términos de cada contexto por los de la receta. Cambiar un texto
     *                        vuelve a pedir la aceptación (ver User::needsCommunityTerms)
     * @return array{created: string[], replaced: string[], kept: string[]} Contextos
     */
    public function install(bool $overwrite = false): array
    {
        $result = ['created' => [], 'replaced' => [], 'kept' => []];

        foreach (collect($this->recipe())->groupBy('context') as $context => $terms) {
            $context = ConsentContext::from($context);
            $exists = ConsentTerm::ofContext($context)->exists();

            if ($exists && ! $overwrite) {
                $result['kept'][] = $context->value;
                continue;
            }

            DB::transaction(function () use ($context, $terms) {
                ConsentTerm::ofContext($context)->delete();

                foreach ($terms as $term) {
                    ConsentTerm::create([
                        'context'  => $context,
                        'position' => $term['position'],
                        'active'   => $term['active'] ?? true,
                        'body'     => $term['body'],
                    ]);
                }
            });

            $result[$exists ? 'replaced' : 'created'][] = $context->value;
        }

        return $result;
    }

    /**
     * Al revés: guarda en la receta los términos de la web, para subirlos a git.
     *
     * @return int Términos exportados
     */
    public function export(): int
    {
        // En el orden del enum (publicación primero), como la receta
        $contexts = array_flip(array_map(fn(ConsentContext $context) => $context->value, ConsentContext::cases()));
        $terms = ConsentTerm::query()->orderBy('position')->orderBy('id')->get()
            ->sortBy(fn(ConsentTerm $term) => $contexts[$term->context->value], SORT_NUMERIC, false)
            ->values();

        File::put("{$this->root}/" . self::RECIPE, json_encode([
            'terms' => $terms->map(fn(ConsentTerm $term) => [
                'context'  => $term->context->value,
                'position' => $term->position,
                'active'   => $term->active,
                'body'     => $term->getTranslations('body'),
            ])->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");

        return $terms->count();
    }

    /** @return array<int, array{context: string, position: int, active?: bool, body: array<string, string>}> */
    private function recipe(): array
    {
        $path = "{$this->root}/" . self::RECIPE;

        if (! is_file($path)) {
            throw new RuntimeException("No existe la receta {$path}");
        }

        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR)['terms'] ?? [];
    }
}
