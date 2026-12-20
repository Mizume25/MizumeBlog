<?php

namespace App\Filters;

use App\Enums\RevisionStatus;
use App\Models\Author;
use App\Models\Media;
use App\Models\Series;
use App\Models\Tag;
use App\Models\Work;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lista de tickets del backoffice (RevisionFilterRequest). Sin ?status= salen solo los pendientes.
 *
 * Ordena por id, que es único y crece con la fecha: ninguna fila se repite ni se salta entre páginas.
 */
class RevisionFilter
{
    public function __construct(private array $filters) {}

    public function apply(Builder $query): Builder
    {
        $status = $this->filters['status'] ?? RevisionStatus::Pending->value;

        return $query
            ->when($status !== 'all', fn(Builder $query) => $query->where('status', $status))
            ->when($this->filters['search'] ?? null, fn(Builder $query, string $search) => $this->search($query, $search))
            ->when($this->filters['type'] ?? null, fn(Builder $query, string $type) => $query->where('revisable_type', $type))
            ->when($this->filters['action'] ?? null, fn(Builder $query, string $action) => $query->where('action', $action))
            ->when($this->filters['source'] ?? null, fn(Builder $query, string $source) => $query->where('source', $source))
            ->when($this->filters['flagged'] ?? false, fn(Builder $query) => $query->whereNotNull('flags'))
            ->when($this->filters['from'] ?? null, fn(Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($this->filters['to'] ?? null, fn(Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            // Los pendientes, por orden de llegada; el resto, lo último primero
            ->orderBy('id', $status === RevisionStatus::Pending->value ? 'asc' : 'desc');
    }

    /** Nombre de la ficha (también en la papelera) o nombre / email de quien hizo el cambio */
    private function search(Builder $query, string $search): Builder
    {
        $like = '%' . addcslashes($search, '%_\\') . '%';

        return $query->where(fn(Builder $q) => $q
            ->whereHas('user', fn(Builder $user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $like))
            ->orWhereHasMorph('revisable', [Work::class, Author::class, Tag::class, Series::class], fn(Builder $entity) => $entity->withTrashed()->search($search))
            ->orWhereHasMorph('revisable', [Media::class], fn(Builder $media) => $media->searchName($search))
            // Imagen ya borrada: solo queda su copia en el ticket
            ->orWhere('changes->image->old->name', 'like', $like));
    }
}
