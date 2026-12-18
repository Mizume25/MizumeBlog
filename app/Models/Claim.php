<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use App\Enums\ClaimTarget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use LogicException;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property array $social_proof_url
 * @property ClaimStatus $status
 * @property string $message
 * @property int|null $user_id
 */
class Claim extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name',
        'email',
        'social_proof_url',
        'message',
        'target',
        'target_url',
    ];

    protected function casts(): array
    {
        return [
            'status' => ClaimStatus::class,
            'target' => ClaimTarget::class,
            'good_faith_at' => 'datetime',
            'social_proof_url' => 'array',
            'verification_token_expires_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Claim $claim) {
            $claimantAlreadyVerified = $claim->user_id
                && optional(User::find($claim->user_id))->email_verified_at;

            if ($claimantAlreadyVerified) {
                // Ya demostró controlar su cuenta al hacer login — se salta
                // la verificación de email de este formulario.
                $claim->status = ClaimStatus::UnderReview;
                $claim->email_verified_at = now();
            } else {
                $claim->verification_token = Str::random(64);
                $claim->verification_token_expires_at = now()->addHours(24);
                $claim->status ??= ClaimStatus::PendingVerification;
            }
        });
    }

    // --- Relaciones ---

    /** Obra reclamada (target = work). Con las borradas: la reclamación sigue siendo parte de la auditoría */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class)->withTrashed();
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'claims_post', 'claims_id', 'post_id')
            ->withTimestamps();
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'claims_media', 'claims_id', 'media_id')
            ->withTimestamps();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // --- Scopes ---

    public function scopeAwaitingReview(Builder $query): Builder
    {
        return $query->where('status', ClaimStatus::UnderReview);
    }

    /**
     * Abierta: en revisión, o sin verificar con el enlace aún vigente (una caducada ya no cuenta).
     * Mientras lo está, lo reclamado es la prueba: no se puede borrar (MediaPolicy).
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where(fn(Builder $q) => $q->where('status', ClaimStatus::UnderReview)
            ->orWhere(fn(Builder $q) => $q->where('status', ClaimStatus::PendingVerification)
                ->where('verification_token_expires_at', '>', now())));
    }

    public function scopePendingVerification(Builder $query): Builder
    {
        return $query->where('status', ClaimStatus::PendingVerification);
    }

    // --- Verificación ---

    /** Invocado al pulsar el enlace del email, token de un solo uso. */
    public function verifyEmail(): bool
    {
        if ($this->status !== ClaimStatus::PendingVerification) {
            return false; // ya verificado o resuelto: el token no se reutiliza
        }

        if ($this->verification_token_expires_at?->isPast()) {
            return false;
        }

        $this->forceFill([
            'email_verified_at' => now(),
            'status' => ClaimStatus::UnderReview,
            'verification_token' => null,
        ])->save();

        return true;
    }

    // --- Resolución ---
    //
    // Una claim solo comunica al reclamante con el administrador: resolverla NO actúa sobre
    // los posts ni las imágenes reclamados (el admin lo hace a mano desde el taller si procede).
    // Solo se resuelve desde under_review, y una vez resuelta no se reabre (auditoría).

    /** Se puede aceptar o rechazar: email verificado y aún sin resolver */
    public function isReviewable(): bool
    {
        return $this->status === ClaimStatus::UnderReview;
    }

    /** Sigue sin verificar y el enlace del email ya caducó */
    public function isExpired(): bool
    {
        return $this->status === ClaimStatus::PendingVerification
            && (bool) $this->verification_token_expires_at?->isPast();
    }

    public function approve(User $admin, ?string $notes = null): void
    {
        $this->resolve(ClaimStatus::Approved, $admin, $notes);
    }

    public function reject(User $admin, ?string $notes = null): void
    {
        $this->resolve(ClaimStatus::Rejected, $admin, $notes);
    }

    /** @throws LogicException si no está en revisión (sin verificar o ya resuelta) */
    private function resolve(ClaimStatus $status, User $admin, ?string $notes): void
    {
        if (! $this->isReviewable()) {
            throw new LogicException("La claim {$this->id} no está en revisión ({$this->status->value})");
        }

        $this->forceFill([
            'status' => $status,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'resolution_notes' => $notes,
        ])->save();
    }
}
