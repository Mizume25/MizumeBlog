<?php

namespace App\Services;

use App\Enums\PostHiddenReason;
use App\Enums\ReportOutcome;
use App\Enums\ReportReason;
use App\Enums\UserRole;
use App\Enums\ViolationType;
use App\Models\BannedUser;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportIgnoredNotification;
use App\Notifications\ReportResolvedNotification;
use Illuminate\Support\Facades\DB;

/**
 * Qué pasa al cerrar un reporte y con el plazo del autor. El autor recibe un solo correo y nunca sabe
 * quién ha reportado ni ve las notas internas.
 */
class ReportService
{
    /** Días que tiene el autor para corregir lo pendiente */
    public const AUTHOR_DAYS = 7;

    public function __construct(private StrikeService $strikes) {}

    /**
     * Cierra un reporte como fundado o lo rechaza.
     *
     * @return bool false si ya estaba cerrado (no cambia nada)
     */
    public function close(Report $report, User $admin, bool $founded, ?string $notes, ?ReportOutcome $outcome = null, ?string $message = null): bool
    {
        // Bloquea la fila: si dos administradores lo cierran a la vez, el segundo recibe un aviso
        $closed = DB::transaction(function () use ($report, $admin, $founded, $notes, $outcome, $message) {
            $locked = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isReviewable()) {
                return null;
            }

            $founded
                ? $locked->resolve($admin, $notes, $outcome, $message)
                : $locked->reject($admin, $notes);

            // Antes de las faltas: si una banea, el post ya está retirado y no cambia de motivo
            if ($founded && $outcome === ReportOutcome::Withdrawn) {
                $this->postsOf($locked)->each(fn(Post $post) => $post->hide(PostHiddenReason::Moderation));
            }

            return $locked;
        });

        if ($closed === null) {
            return false;
        }

        if ($founded) {
            $this->sanction($closed);
        }

        return true;
    }

    /**
     * El autor avisa de que ya lo ha corregido: para el plazo. Pasado el plazo sigue valiendo (la falta no se quita).
     */
    public function markDone(Report $report): bool
    {
        return Report::whereKey($report->id)->awaitingAuthor()->toBase()
            ->update(['author_done_at' => now(), 'updated_at' => now()]) === 1;
    }

    /** Plazos vencidos sin aviso del autor: una falta leve, una sola vez por reporte (tarea diaria) */
    public function penalizeIgnored(): void
    {
        Report::query()->awaitingAuthor()
            ->whereNull('ignored_checked_at')
            ->where('author_due_at', '<=', now())
            ->get()
            ->each(fn(Report $report) => rescue(fn() => $this->penalize($report)));
    }

    /** Falta al dueño de cada post (también los de la papelera) y, si el reporte tiene resultado, su correo */
    private function sanction(Report $report): void
    {
        $type = match ($report->reason) {
            ReportReason::Spam      => ViolationType::Spam,
            ReportReason::Offensive => ViolationType::OffensiveContent,
            default                 => ViolationType::ReportMinor,
        };

        // Dueños a los que este cierre ha baneado: solo reciben el correo del baneo
        $banned = [];

        foreach ($this->postsOf($report) as $post) {
            if (! $owner = $post->user) {
                continue;
            }

            // null si es administrador; ya existente si el post ya tenía esa falta: el correo sale igual, sin ella
            $log = $this->strikes->record($owner, $type, $post, notifyStrike: false);

            if ($log?->relationLoaded('causedBan')) {
                $banned[$owner->id] = true;
            }

            // Sin resultado (seeders, datos antiguos) no hay nada que contar
            if (isset($banned[$owner->id]) || $report->outcome === null) {
                continue;
            }

            $new = $log?->wasRecentlyCreated ? $log : null;

            $owner->notify(ReportResolvedNotification::for($report, $post, $new, $new ? $this->strikes->count($owner, $new->severity) : 0)
                ->locale($owner->mailLocale())
                ->afterCommit());
        }
    }

    private function penalize(Report $report): void
    {
        $penalty = DB::transaction(function () use ($report) {
            $locked = Report::whereKey($report->id)->awaitingAuthor()->whereNull('ignored_checked_at')->lockForUpdate()->first();

            if (! $locked) {
                return null;
            }

            // Se apunta aunque no toque falta: no se vuelve a mirar (tampoco cuando la falta caduque)
            $locked->forceFill(['ignored_checked_at' => now()])->save();

            // A un administrador no se le ponen faltas
            return $this->postsOf($locked)->first(fn(Post $post) => self::authorCanFix($post) && ! $post->user->isAdmin());
        });

        if (! $penalty) {
            return;
        }

        $log = $this->strikes->record($penalty->user, ViolationType::ReportIgnored, $penalty);

        // Si la falta banea, ya sale el correo del baneo
        if ($log && ! $log->relationLoaded('causedBan')) {
            $penalty->user->notify(ReportIgnoredNotification::for($penalty)->locale($penalty->user->mailLocale()));
        }
    }

    /** Si algún post del reporte lo puede corregir su autor: sin eso no se le puede dar un plazo (ResolveReport) */
    public function canAskAuthor(Report $report): bool
    {
        return $this->postsOf($report)->contains(fn(Post $post) => self::authorCanFix($post));
    }

    /** No si está retirado, oculto o en la papelera, ni si su autor ya no puede editarlo */
    private static function authorCanFix(Post $post): bool
    {
        $owner = $post->user;

        return $owner !== null
            && ! $post->trashed()
            && $post->hidden_at === null
            && $owner->hasRoleAtLeast(UserRole::Editor)
            && $owner->deletion_requested_at === null
            && ! BannedUser::isBanned($owner->email);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Post> */
    private function postsOf(Report $report)
    {
        return $report->posts()->withTrashed()->with('user')->get();
    }
}
