<?php

namespace App\Models;

use App\Enums\ArticleType;
use App\Enums\PostHiddenReason;
use App\Services\ContentPurgeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Baneo de un email. Los automáticos (StrikeService) tienen banned_by = null y los de un administrador
 * (AccountModerationService), su id. Ninguno lleva IP (se comparten). expires_at = null es permanente.
 * purge_at: cuándo se borra el contenido (solo en los permanentes; null = nada que borrar).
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
        'purge_at',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'purge_at' => 'datetime'];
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

    // --- Borrado del contenido (permanentes) ---

    /**
     * Empieza la cuenta atrás: el contenido se borra a los 30 días y los posts que se veían se ocultan ya.
     * Los que ya estaban ocultos conservan su motivo; el borrado se los lleva igualmente.
     */
    public function schedulePurge(User $user): void
    {
        $this->forceFill(['purge_at' => now()->addDays(ContentPurgeService::RETENTION_DAYS)])->save();

        Post::withTrashed()->ownedBy($user)->ofArticleType(ArticleType::Work)->whereNull('hidden_at')->get()
            ->each(fn(Post $post) => $post->hide(PostHiddenReason::Banned));
    }

    /** Si ese correo tiene un baneo en vigor cuyo borrado aún no ha terminado */
    public static function purgePending(string $email): bool
    {
        return static::query()->forEmail($email)->active()->whereNotNull('purge_at')->exists();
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
