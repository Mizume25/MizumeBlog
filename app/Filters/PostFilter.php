<?php

namespace App\Filters;

use App\Enums\PostFilterType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class PostFilter
{
    /**
     * Órdenes del taller (?order=), los mismos que WORKSHOP_POST_ORDERS en el frontend.
     * recent = creación · updated = última edición · title = alfabético · featured = destacados primero
     */
    public const ORDERS = ['recent', 'updated', 'title', 'featured'];

    public function __construct(private array $filters) {}

    /**
     * ?search= busca en el título del post O en el nombre de su usuario.
     *
     * Las dos condiciones van agrupadas en un where(): sin el grupo, el orWhere
     * quedaría al nivel del resto de la query y se saltaría los filtros externos
     * ($work->posts(), publishPosts()...).
     */
    public function apply(Builder $query): Builder
    {
        $query->when(
            $this->filters['search'] ?? null,
            fn($q, $v) => $q->where(
                fn(Builder $q) => $q->searchTitle($v)
                    ->orWhereHas('user', fn($u) => $u->search($v))
            )
        );

        return $query;
    }

    /**
     * ?search= busca únicamente en el título del post.
     *
     * Para listados donde todos los posts son del mismo usuario (taller):
     * buscar también por nombre de usuario devolvería todos los resultados.
     * Acepta también una relación (p. ej. Auth::user()->posts()) sin tener que extraer su Builder.
     */
    public function applyTitle(Builder|Relation $query): Builder|Relation
    {
        $query->when(
            $this->filters['search'] ?? null,
            fn($q, $v) => $q->searchTitle($v)
        );

        return $query;
    }


    /** ?status= filtra por estado: all | publish | pendings | drafts | trash */
    public function applyPostStatus(Builder|Relation $query): Builder|Relation
    {
        $query->when(
            PostFilterType::tryFrom($this->filters['status'] ?? ''),
            fn($q, PostFilterType $type) => $q->postStatus($type)
        );

        return $query;
    }

    /**
     * ?order= ordena en el servidor (el orden afecta a todas las páginas, no solo a la visible).
     * Sin order (o desconocido): los más recientes primero.
     * title es traducible: se ordena por el idioma actual y, si falta, por el de respaldo.
     */
    public function applyOrder(Builder|Relation $query): Builder|Relation
    {
        $order = in_array($this->filters['order'] ?? null, self::ORDERS, true) ? $this->filters['order'] : 'recent';

        return match ($order) {
            'updated'  => $query->latest('updated_at')->latest('id'),
            'title'    => $this->orderByTitle($query),
            'featured' => $query->orderByRaw('featured_at IS NULL')->latest('featured_at')->latest()->latest('id'),
            default    => $query->latest()->latest('id'),
        };
    }

    private function orderByTitle(Builder|Relation $query): Builder|Relation
    {
        // wrap() traduce title->es a la sintaxis JSON de cada motor (MariaDB en local, SQLite en tests)
        $grammar = $query->getQuery()->getGrammar();
        $locale = $grammar->wrap('title->' . app()->getLocale());
        $fallback = $grammar->wrap('title->' . config('app.fallback_locale'));

        return $query->orderByRaw("COALESCE({$locale}, {$fallback}) ASC")->latest('id');
    }
}
