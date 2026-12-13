<?php

namespace App\Models\Concerns;

use App\Enums\EntityStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Estado de una ficha neutra: pending (sin moderar) ↔ verified. Un cambio de un editor la devuelve a pending.
 * Una ficha pending ya se puede usar para escribir posts (no bloquea al usuario).
 * created_by es solo atribución: NO da permisos sobre la ficha.
 */
trait HasEntityStatus
{
    public function initializeHasEntityStatus(): void
    {
        $this->mergeCasts(['status' => EntityStatus::class, 'verified_at' => 'datetime']);
    }

    public static function bootHasEntityStatus(): void
    {
        static::creating(function (self $model) {
            $model->created_by ??= auth()->id();
        });

        // verified_at acompaña siempre a status, se cambie como se cambie (markAsVerified, factories, seeders…)
        static::saving(function (self $model) {
            if ($model->isVerified()) {
                $model->verified_at ??= now();
            } else {
                $model->verified_at = null;
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isVerified(): bool
    {
        return $this->status === EntityStatus::Verified;
    }

    public function markAsVerified(): bool
    {
        return $this->forceFill(['status' => EntityStatus::Verified])->save();
    }

    public function markAsPending(): bool
    {
        return $this->forceFill(['status' => EntityStatus::Pending])->save();
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('status'), EntityStatus::Verified);
    }

    public function scopeUnverified(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('status'), EntityStatus::Pending);
    }
}
