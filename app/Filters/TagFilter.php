<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class TagFilter 
{
    public function __construct(private array $filters) {}

    public function apply (Builder $query) 
    {
        return $query->
        when($this->filters['search'] ?? null, fn($q, $v) => $q->search($v));
    }
}