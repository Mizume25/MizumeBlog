<?php

namespace App\Models;

use App\Enums\ConsentContext;
use App\Models\Concerns\HasLocalizedTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Condiciones que el usuario acepta con un checkbox en los formularios (ver terminos_de_aceptacion en CLAUDE.md).
 *
 * - post_create: en cada post (posts.terms_accepted_at).
 * - entity_contribution: work, author, tag e imagen; mientras no haya aceptado la versión vigente
 *   (users.community_terms_accepted_at).
 *
 * Un término común a ambos contextos se guarda duplicado (una fila por contexto).
 * Editar un término de entity_contribution cambia su updated_at y vuelve a pedirlo a todos.
 */
class ConsentTerm extends Model
{
    use HasLocalizedTranslations;

    public array $translatable = ['body'];

    protected $fillable = ['context', 'body', 'position', 'active'];

    protected function casts(): array
    {
        return [
            'context'  => ConsentContext::class,
            'active'   => 'boolean',
            'position' => 'integer',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function scopeOfContext(Builder $q, ConsentContext $context): Builder
    {
        return $q->where('context', $context);
    }

    /** Lo que recibe el formulario: id + body en el idioma actual, en orden */
    public static function forForm(ConsentContext $context): Collection
    {
        return static::active()->ofContext($context)->orderBy('position')->get(['id', 'body']);
    }

    /** Ids activos del contexto: el FormRequest exige que lleguen todos marcados */
    public static function activeIds(ConsentContext $context): array
    {
        return static::active()->ofContext($context)->pluck('id')->all();
    }

    /** Última modificación de los términos activos del contexto (null si no hay ninguno) */
    public static function lastUpdate(ConsentContext $context): ?Carbon
    {
        $last = static::active()->ofContext($context)->max('updated_at');

        return $last === null ? null : Carbon::parse($last);
    }
}
