<?php

namespace App\Models;

use App\Enums\ViolationSeverity;
use App\Enums\ViolationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una falta de un usuario. Las crea StrikeService: nadie las pone a mano.
 * Caduca a los config('strikes.expires_months') meses (expires_at) y se conserva 12 meses más (model:prune).
 */
class ViolationLog extends Model
{
    use HasFactory, MassPrunable;

    /** Meses que se conserva una falta ya caducada (política de privacidad) */
    public const KEEP_MONTHS = 12;

    protected $fillable = [
        'action',
        'severity',
        'attempts_count',
        'post_id',
        'user_id',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'action'     => ViolationType::class,
            'severity'   => ViolationSeverity::class,
            'expires_at' => 'datetime',
        ];
    }

    /** Faltas caducadas hace más de KEEP_MONTHS meses (model:prune) */
    public function prunable(): Builder
    {
        return static::query()->where('expires_at', '<', now()->subMonths(self::KEEP_MONTHS));
    }

    // --- Relaciones ---

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    // --- Scopes ---

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeRecent(Builder $query, int $hours): Builder
    {
        return $query->where('created_at', '>=', now()->subHours($hours));
    }

    /** Las que aún no han caducado */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now());
    }
}
