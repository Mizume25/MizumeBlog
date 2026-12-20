<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class PolicyFilter
{
    public function __construct(private array $filters) {}

    /** ?search= busca en el título, en cualquier idioma. ?audience= no amplía lo que ve cada rol (Post::policiesFor) */
    public function apply(Builder $query): Builder
    {
        $query->when($this->filters['search'] ?? null, fn($q, $v) => $q->searchTitle($v));
        $query->when($this->filters['audience'] ?? null, fn($q, $v) => $q->where('audience', $v));

        return $query;
    }
}
