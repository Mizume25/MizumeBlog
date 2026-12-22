<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Revisión diaria de accesibilidad multilenguaje (accessibility:translations): qué le falta en español
 * o en inglés al contenido que se ve en la web. Una por día; la de hoy cierra la anterior.
 *
 * items: [{type: work|author|tag|page, id, name, missing: {campo: ["es", "en"]}}]
 */
class AccessibilityReview extends Model
{
    use MassPrunable;

    public const string PENDING = 'pending';
    public const string RESOLVED = 'resolved';

    /** Las resueltas se borran pasado este tiempo: la siguiente revisión ya dice lo que falta */
    public const int PRUNE_AFTER_DAYS = 30;

    protected $fillable = ['reviewed_on', 'status', 'items', 'total', 'resolved_by', 'resolved_at'];

    protected function casts(): array
    {
        return [
            'reviewed_on' => 'date',
            'items'       => 'array',
            'total'       => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /** «Accesibilidad multilenguaje — 2026-12-22» */
    public function name(): string
    {
        return __('accessibility.review_name', ['date' => $this->reviewed_on->toDateString()]);
    }

    /** $admin null: la cierra el sistema (hay una revisión más reciente o ya no falta nada) */
    public function resolve(?User $admin = null): bool
    {
        return $this->forceFill(['status' => self::RESOLVED, 'resolved_by' => $admin?->id, 'resolved_at' => now()])->save();
    }

    public function prunable(): Builder
    {
        return static::query()
            ->where('status', self::RESOLVED)
            ->where('resolved_at', '<=', now()->subDays(self::PRUNE_AFTER_DAYS));
    }
}
