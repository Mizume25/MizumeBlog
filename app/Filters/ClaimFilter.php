<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

/**
 * Lista de claims del backoffice: ?search= (nombre o email del reclamante) y ?status= (ClaimStatus).
 */
class ClaimFilter
{
    public function __construct(private array $filters) {}

    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->filters['search'] ?? null, function (Builder $query, string $search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(fn(Builder $q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($this->filters['status'] ?? null, fn(Builder $query, string $status) => $query->where('status', $status));
    }
}
