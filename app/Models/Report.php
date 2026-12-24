<?php

namespace App\Models;

use App\Enums\ReportOutcome;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Services\ReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use LogicException;

/**
 * Reporte de moderación: un usuario verificado avisa de que un post (o imágenes de su galería)
 * incumple las normas de la comunidad. Las reclamaciones de derechos van en Claim.
 *
 * Como las claims, solo comunica: resolverlo deja constancia (quién, cuándo, notas) pero no toca
 * el contenido; si hay que corregir o retirar algo, el administrador lo hace desde el taller.
 *
 * @property int $id
 * @property int|null $user_id
 * @property ReportReason $reason
 * @property string $message
 * @property ReportStatus $status
 */
class Report extends Model
{
    use HasFactory;

    protected $fillable = ['message', 'reason'];

    protected function casts(): array
    {
        return [
            'status'      => ReportStatus::class,
            'reason'      => ReportReason::class,
            'resolved_at' => 'datetime',
            // Solo en los fundados (ReportService)
            'outcome'        => ReportOutcome::class,
            'author_due_at'  => 'datetime',
            'author_done_at' => 'datetime',
            'ignored_checked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Report $report) {
            $report->status ??= ReportStatus::Pending;
        });
    }

    // --- Relaciones ---

    /** Quién lo envió (null si borró su cuenta) */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'reports_post')->withTimestamps();
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'reports_media')->withTimestamps();
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // --- Scopes ---

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Pending);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Resolved);
    }

    /** Fundados que el autor tiene que corregir y aún no ha avisado (vencidos incluidos) */
    public function scopeAwaitingAuthor(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Resolved)
            ->where('outcome', ReportOutcome::AuthorAction)
            ->whereNull('author_done_at');
    }

    public function isAwaitingAuthor(): bool
    {
        return $this->status === ReportStatus::Resolved
            && $this->outcome === ReportOutcome::AuthorAction
            && $this->author_done_at === null;
    }

    public function isOverdue(): bool
    {
        return $this->isAwaitingAuthor() && (bool) $this->author_due_at?->isPast();
    }

    // --- Resolución ---
    //
    // resolved = el reporte era fundado (se ha actuado o se actuará desde el taller)
    // rejected = no incumple las normas
    // Solo desde pending, y una vez cerrado no se reabre (auditoría).

    public function isReviewable(): bool
    {
        return $this->status === ReportStatus::Pending;
    }

    /** @param string|null $authorMessage Lo que lee el autor; las notas son internas */
    public function resolve(User $admin, ?string $notes = null, ?ReportOutcome $outcome = null, ?string $authorMessage = null): void
    {
        $this->close(ReportStatus::Resolved, $admin, $notes, [
            'outcome'        => $outcome,
            'author_message' => $authorMessage,
            'author_due_at'  => $outcome === ReportOutcome::AuthorAction ? now()->addDays(ReportService::AUTHOR_DAYS) : null,
        ]);
    }

    public function reject(User $admin, ?string $notes = null): void
    {
        $this->close(ReportStatus::Rejected, $admin, $notes);
    }

    /** @throws LogicException si ya está cerrado */
    private function close(ReportStatus $status, User $admin, ?string $notes, array $result = []): void
    {
        if (! $this->isReviewable()) {
            throw new LogicException("El reporte {$this->id} ya está cerrado ({$this->status->value})");
        }

        $this->forceFill([
            'status'           => $status,
            'resolved_by'      => $admin->id,
            'resolved_at'      => now(),
            'resolution_notes' => $notes,
            ...$result,
        ])->save();
    }
}
