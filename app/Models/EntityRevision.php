<?php

namespace App\Models;

use App\Enums\RevisionAction;
use App\Enums\RevisionSource;
use App\Enums\RevisionStatus;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Tickets de revisión de las fichas neutras (Work, Author, Tag) y de sus imágenes (Media).
 *
 * El cambio ya está aplicado siempre, sea cual sea el estado:
 * pending  → un administrador aún no lo ha mirado; la ficha enseña el aviso «sin moderar»
 * approved → revisado (o hecho por un administrador o por el sistema)
 * rejected → sin uso: no hay cambios que descartar. Se mantiene por las filas antiguas
 *
 * No es un historial: los resueltos se borran a las PRUNE_AFTER_HOURS horas (model:prune, cada hora).
 * Los crea y los resuelve RevisionService.
 *
 * changes: solo el diff → { "sinopsi.en": { "old": ..., "new": ... }, "authors": { "old": [1,2], "new": [1,3] } }
 */
class EntityRevision extends Model
{
    use MassPrunable;

    /** Horas que se conserva un ticket después de resolverse */
    public const PRUNE_AFTER_HOURS = 24;

    private const PENDING_COUNT_KEY = 'entity-revisions.pending';

    /** Interruptor global de Revisionable: RevisionService guarda él mismo el ticket del cambio completo. */
    private static bool $recording = true;

    protected $fillable = [
        'action',
        'changes',
        'reason',
        'status',
        'source',
        'flags',
        'user_id',
        'reviewed_by',
        'reviewed_at',
        'review_note',
        'reverts_id',
        'batch',
    ];

    protected function casts(): array
    {
        return [
            'action'      => RevisionAction::class,
            'status'      => RevisionStatus::class,
            'source'      => RevisionSource::class,
            'changes'     => 'array',
            'flags'       => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn() => static::forgetPendingCount());
        static::deleted(fn() => static::forgetPendingCount());
    }

    // --- Contador de pendientes (menú del administrador, en todas las páginas) ---

    public static function pendingCount(): int
    {
        return Cache::remember(self::PENDING_COUNT_KEY, 300, fn() => static::pending()->count());
    }

    /** Tras el commit: antes, otra petición volvería a guardar en caché el número antiguo */
    public static function forgetPendingCount(): void
    {
        DB::afterCommit(fn() => Cache::forget(self::PENDING_COUNT_KEY));
    }

    // --- Grabación ---

    public static function isRecording(): bool
    {
        return self::$recording;
    }

    /** Ejecuta $callback sin que Revisionable registre revisiones automáticas. */
    public static function withoutRecording(Closure $callback): mixed
    {
        $previous = self::$recording;
        self::$recording = false;

        try {
            return $callback();
        } finally {
            self::$recording = $previous;
        }
    }

    // --- Diff ---

    /**
     * Compara dos fotos de una ficha (Moderated::revisionState) → { campo: { old, new } }.
     * Vacío es vacío: null, '' y [] no se consideran cambios entre sí.
     */
    public static function compare(array $before, array $after): array
    {
        $changes = [];

        foreach (array_keys($before + $after) as $field) {
            $old = self::orNull($before[$field] ?? null);
            $new = self::orNull($after[$field] ?? null);

            if ($old !== $new) {
                $changes[$field] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }

    /** Une dos cambios seguidos: conserva los `old` del primero y quita lo que ha vuelto a como estaba. */
    public static function merge(array $first, array $second): array
    {
        foreach ($second as $field => $change) {
            $first[$field] = ['old' => $first[$field]['old'] ?? (isset($first[$field]) ? null : $change['old']), 'new' => $change['new']];
        }

        return array_filter($first, fn(array $change) => $change['old'] !== $change['new']);
    }

    private static function orNull(mixed $value): mixed
    {
        return $value === '' || $value === [] ? null : $value;
    }

    // --- Relaciones ---

    /** Ficha revisada; incluye las de la papelera para poder mostrarlas y restaurarlas. Imagen borrada: null. */
    public function revisable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /** Quién hizo el cambio. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Revisión que esta deshace. */
    public function reverts(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverts_id');
    }

    /** Revisiones que deshacen a esta. */
    public function reversions(): HasMany
    {
        return $this->hasMany(self::class, 'reverts_id');
    }

    // --- Scopes ---

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', RevisionStatus::Pending);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', RevisionStatus::Approved);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', RevisionStatus::Rejected);
    }

    public function scopeByUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    /** Tickets recientes de un usuario (regla de ráfaga de AnalyzeRevision). */
    public function scopeRecentBy(Builder $query, User $user, int $minutes): Builder
    {
        return $query->byUser($user)->where('created_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * Una fila por importación (lista del backoffice): de cada `batch`, solo su primer ticket entre los que
     * cumplen el filtro ya aplicado. Los tickets sueltos no cambian.
     */
    public function scopeOnePerBatch(Builder $query): Builder
    {
        $firsts = (clone $query)->reorder()->whereNotNull('batch')->groupBy('batch')->selectRaw('MIN(id)');

        return $query->where(fn(Builder $q) => $q->whereNull('batch')->orWhereIn('id', $firsts));
    }

    /**
     * Resumen de cada importación: obras (un ticket por obra), cuántas siguen pendientes y cuántos
     * autores y etiquetas distintos llevan.
     *
     * @param string[] $batches
     * @return Collection<string, array{works: int, pending: int, authors: int, tags: int}>
     */
    public static function batchSummaries(array $batches): Collection
    {
        if ($batches === []) {
            return collect();
        }

        $ids = fn(Collection $tickets, string $field) => $tickets
            ->flatMap(fn(self $ticket) => (array) ($ticket->diff()[$field]['new'] ?? []))
            ->unique()
            ->count();

        return static::query()->whereIn('batch', $batches)->get(['id', 'batch', 'status', 'changes'])
            ->groupBy('batch')
            ->map(fn($tickets) => [
                'works'   => $tickets->count(),
                'pending' => $tickets->filter(fn(self $ticket) => $ticket->isPending())->count(),
                'authors' => $ids($tickets->toBase(), 'authors'),
                'tags'    => $ids($tickets->toBase(), 'tags'),
            ])
            ->toBase();
    }

    // --- Estado ---

    public function isPending(): bool
    {
        return $this->status === RevisionStatus::Pending;
    }

    public function isFlagged(): bool
    {
        return ! empty($this->flags);
    }

    /** Nombre de la ficha; de una imagen ya borrada, el de su copia. */
    public function entityName(): ?string
    {
        return $this->revisable?->revisionName() ?? $this->diff()['image']['old']['name'] ?? null;
    }

    /** La ficha está en la papelera o, si era una imagen, ya no existe. */
    public function entityIsGone(): bool
    {
        $entity = $this->revisable;

        return $entity === null || (method_exists($entity, 'trashed') && $entity->trashed());
    }

    /**
     * Diff de la revisión. Dentro del modelo usa SIEMPRE este método (o getAttribute):
     * $this->changes es la propiedad interna de Eloquent, no la columna.
     * Desde fuera, $revision->changes sí devuelve la columna.
     */
    public function diff(): array
    {
        return $this->getAttribute('changes') ?? [];
    }

    /** Campos tocados por la revisión ("sinopsi.en", "authors"...). */
    public function changedFields(): array
    {
        return array_keys($this->diff());
    }

    // --- Purga ---

    /** Todo lo resuelto hace más de 24 horas. Los pendientes no se borran nunca: la ficha enseña el aviso. */
    public function prunable(): Builder
    {
        return static::query()
            ->where('status', '!=', RevisionStatus::Pending)
            ->where('reviewed_at', '<=', now()->subHours(self::PRUNE_AFTER_HOURS));
    }
}
