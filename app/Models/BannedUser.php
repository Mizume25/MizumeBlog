<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Baneo de un email. Los automáticos (StrikeService) tienen banned_by = null y nunca llevan IP (se comparten).
 * expires_at = null es permanente.
 */
class BannedUser extends Model
{
    use HasFactory;

    protected $fillable = [
        'email',
        'ip_address',
        'reason',
        'banned_by',
        'expires_at',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function bannedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'banned_by');
    }

    // --- Scopes ---

    public function scopeForEmail(Builder $query, string $email): Builder
    {
        return $query->where('email', $email);
    }

    public function scopeForIp(Builder $query, string $ip): Builder
    {
        return $query->where('ip_address', $ip);
    }

    /** Los que siguen en vigor: permanentes o con la fecha por llegar */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(fn(Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    // --- Accessors ---

    protected function bannedAt(): Attribute
    {
        return Attribute::get(fn() => $this->created_at);
    }

    public function isPermanent(): bool
    {
        return $this->expires_at === null;
    }

    // --- Consulta principal ---

    public static function isBanned(string $email, ?string $ip = null): bool
    {
        return static::query()
            ->active()
            ->where(function (Builder $query) use ($email, $ip) {
                $query->where('email', $email);

                if ($ip !== null) $query->orWhere('ip_address', $ip);

            })
            ->exists();
    }

    /** El baneo en vigor de un email (el permanente si hay varios; si no, el que dura más) */
    public static function activeFor(string $email): ?self
    {
        $bans = static::query()->forEmail($email)->active()->get();

        return $bans->first(fn(self $ban) => $ban->isPermanent()) ?? $bans->sortByDesc('expires_at')->first();
    }
}
