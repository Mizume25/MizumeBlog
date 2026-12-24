<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

/**
 * Lista de reportes del backoffice: ?search= (título del post o nombre / email de quien reporta),
 * ?status= (ReportStatus), ?reason= (ReportReason) y ?awaiting=1 (pendientes del autor, vencidos incluidos).
 */
class ReportFilter
{
    public function __construct(private array $filters) {}

    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->filters['search'] ?? null, function (Builder $query, string $search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(fn(Builder $q) => $q
                    ->whereHas('user', fn(Builder $u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like))
                    ->orWhereHas('posts', fn(Builder $p) => $p->withTrashed()->searchTitle($search)));
            })
            ->when($this->filters['status'] ?? null, fn(Builder $query, string $status) => $query->where('status', $status))
            ->when($this->filters['reason'] ?? null, fn(Builder $query, string $reason) => $query->where('reason', $reason))
            ->when($this->filters['awaiting'] ?? null, fn(Builder $query) => $query->awaitingAuthor());
    }
}
