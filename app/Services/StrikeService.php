<?php

namespace App\Services;

use App\Enums\PostHiddenReason;
use App\Enums\ViolationSeverity;
use App\Enums\ViolationType;
use App\Models\BannedUser;
use App\Models\Post;
use App\Models\User;
use App\Models\ViolationLog;
use App\Notifications\BannedNotification;
use App\Notifications\StrikeNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Faltas automáticas: cada acción de mala fe se registra aquí, nadie las pone a mano. Los baneos sí pueden ser
 * también de un administrador (AccountModerationService).
 *
 * 10 leves → baneo temporal; 5 medias o 2 severas → permanente (config/strikes.php).
 * Cada falta caduca a los 3 meses. Los administradores nunca reciben faltas ni baneos.
 * El baneo es siempre por email: las IP se comparten.
 */
class StrikeService
{
    /** Minutos que se acumulan las peticiones bloqueadas antes de contar como falta */
    private const WINDOW_MINUTES = 10;

    /**
     * Registra una falta. Devuelve null si el usuario es administrador.
     *
     * Si es la misma falta que otra reciente (cooldown) o ya hay una activa del mismo post (decisiones de
     * moderación), no crea otra: la devuelve, con wasRecentlyCreated = false.
     * Si la falta provoca un baneo, la devuelta lleva la relación `causedBan`.
     *
     * @param bool $notifyStrike false: no manda el correo de la falta (va dentro de otro). El del baneo sale siempre
     */
    public function record(User $user, ViolationType $type, ?Post $post = null, int $attempts = 1, bool $notifyStrike = true): ?ViolationLog
    {
        if ($user->isAdmin()) {
            return null;
        }

        $notify = null;

        $log = DB::transaction(function () use ($user, $type, $post, $attempts, $notifyStrike, &$notify) {
            // Un solo hilo a la vez por usuario: los contadores y el baneo no se pisan
            User::whereKey($user->id)->lockForUpdate()->value('id');

            if ($existing = $this->repeated($user, $type, $post)) {
                if (! $type->isPostModeration()) {
                    $existing->increment('attempts_count', $attempts);
                }

                return $existing;
            }

            $log = ViolationLog::create([
                'user_id'        => $user->id,
                'post_id'        => $post?->id,
                'action'         => $type,
                'severity'       => $type->severity(),
                'attempts_count' => $attempts,
                'expires_at'     => now()->addMonths((int) config('strikes.expires_months')),
            ]);

            $ban = $this->banIfNeeded($user, $log);

            $notify = match (true) {
                $ban !== null => new BannedNotification($ban),
                $notifyStrike && $log->severity !== ViolationSeverity::Light => new StrikeNotification($log, $this->count($user, $log->severity)),
                default => null,
            };

            if ($ban !== null) {
                $log->setRelation('causedBan', $ban);
            }

            return $log;
        });

        if ($notify && $log->wasRecentlyCreated) {
            $user->notify($notify->locale($user->mailLocale())->afterCommit());
        }

        return $log;
    }

    /** Frase para el usuario: «Falta leve: llevas 3 de 10.» */
    public function notice(User $user, ViolationLog $log): string
    {
        return __('strikes.notice', [
            'severity' => __("strikes.severity.{$log->severity->value}"),
            'count'    => $this->count($user, $log->severity),
            'limit'    => $log->severity->limit(),
        ]);
    }

    /**
     * Las faltas que cuentan ahora para cada límite. Las leves, solo las posteriores al último baneo
     * automático: al acabar un baneo temporal empiezan de cero.
     */
    public function count(User $user, ViolationSeverity $severity): int
    {
        $query = ViolationLog::forUser($user)->active()->where('severity', $severity);

        if ($severity === ViolationSeverity::Light && $since = $this->lastAutomaticBan($user)) {
            $query->where('created_at', '>', $since);
        }

        return $query->count();
    }

    /**
     * Lo que enseña la página de faltas del usuario.
     *
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        $strikes = ViolationLog::forUser($user)->active()
            ->with(['post' => fn($query) => $query->withTrashed()->with(['work', 'author'])])
            ->latest()->latest('id')
            ->get();

        return [
            'counts'  => collect(ViolationSeverity::cases())
                ->mapWithKeys(fn(ViolationSeverity $severity) => [$severity->value => $this->count($user, $severity)])
                ->all(),
            'limits'  => collect(ViolationSeverity::cases())
                ->mapWithKeys(fn(ViolationSeverity $severity) => [$severity->value => $severity->limit()])
                ->all(),
            'banDays' => (int) config('strikes.ban_days'),
            'months'  => (int) config('strikes.expires_months'),
            'strikes' => $strikes->map(fn(ViolationLog $log) => [
                'id'         => $log->id,
                'type'       => $log->action->value,
                'severity'   => $log->severity->value,
                'attempts'   => $log->attempts_count,
                'post'       => $log->post ? [
                    'title' => $log->post->title,
                    'url'   => $log->post->trashed() ? null : rescue(fn() => $log->post->showUrl($user), null, false),
                ] : null,
                'created_at' => $log->created_at->format('Y-m-d'),
                'expires_at' => $log->expires_at->format('Y-m-d'),
            ])->values()->all(),
        ];
    }

    /**
     * Levanta los baneos en vigor y da por caducadas sus faltas (la decisión de un administrador). Se cancela el
     * borrado y vuelven a verse los posts ocultos por el baneo, salvo que deban seguir ocultos por otra causa.
     */
    public function lift(User $user): void
    {
        DB::transaction(function () use ($user) {
            BannedUser::forEmail($user->email)->active()->update(['expires_at' => now()]);
            BannedUser::forEmail($user->email)->update(['purge_at' => null]);
            ViolationLog::forUser($user)->active()->update(['expires_at' => now()]);

            Post::withTrashed()->ownedBy($user)->where('hidden_reason', PostHiddenReason::Banned)->get()
                ->each(fn(Post $post) => $post->unhide($post->remainingHiddenReason($user)));
        });
    }

    /**
     * Respuesta bloqueada (429 o 403) de alguien con sesión. Llamado desde bootstrap/app.php: un fallo
     * aquí nunca debe romper la petición. Un exceso suelto no es falta: hace falta acumular varios.
     */
    public function blockedRequest(Request $request, Throwable $exception, int $status): void
    {
        rescue(function () use ($request, $exception, $status) {
            $user = $request->user();

            if (! $user || $user->isAdmin()) {
                return;
            }

            $blocked = match (true) {
                $status === 429 => [$this->throttledType($request), 'requests'],
                $status === 403 && ! $request->isMethodSafe() && $this->isUnauthorized($exception)
                                => [ViolationType::UnauthorizedAccess, 'unauthorized'],
                default         => [null, null],
            };

            [$type, $tolerance] = $blocked;

            if ($type === null) {
                return;
            }

            $key = "strikes:blocked:{$user->id}:{$type->value}";
            $hits = RateLimiter::hit($key, self::WINDOW_MINUTES * 60);

            if ($hits >= (int) config("strikes.tolerance.{$tolerance}")) {
                RateLimiter::clear($key);
                $this->record($user, $type, attempts: $hits);
            }
        });
    }

    // --- Internos ---

    /** La falta anterior de la que esta es repetición, si la hay */
    private function repeated(User $user, ViolationType $type, ?Post $post): ?ViolationLog
    {
        // Una por reporte: de eso se encarga ReportService. Ni se juntan entre reportes ni las frena el cooldown
        if ($type === ViolationType::ReportIgnored) {
            return null;
        }

        $query = ViolationLog::forUser($user)->where('action', $type)->latest('id');

        if ($type->isPostModeration()) {
            return $post ? $query->active()->where('post_id', $post->id)->first() : null;
        }

        return $query->where('created_at', '>=', now()->subMinutes((int) config('strikes.cooldown_minutes')))->first();
    }

    /** Crea el baneo si esta falta ha llevado a su gravedad al límite */
    private function banIfNeeded(User $user, ViolationLog $log): ?BannedUser
    {
        if ($this->count($user, $log->severity) < $log->severity->limit()) {
            return null;
        }

        $active = BannedUser::forEmail($user->email)->active()->get();
        $permanent = $log->severity->isPermanentBan();

        // Ya hay uno permanente; y si toca temporal, basta con cualquiera en vigor
        if ($active->contains(fn(BannedUser $ban) => $ban->isPermanent()) || (! $permanent && $active->isNotEmpty())) {
            return null;
        }

        $days = (int) config('strikes.ban_days');

        // Nunca dos en vigor: el permanente sustituye al temporal
        BannedUser::forEmail($user->email)->active()->update(['expires_at' => now()]);

        $ban = BannedUser::create([
            'email'      => $user->email,
            'reason'     => __("strikes.reason.{$log->severity->value}", ['count' => $log->severity->limit(), 'days' => $days], config('app.locale')),
            'banned_by'  => null,
            'expires_at' => $permanent ? null : now()->addDays($days),
        ]);

        if ($permanent) {
            $ban->schedulePurge($user);
        }

        return $ban;
    }

    private function lastAutomaticBan(User $user): mixed
    {
        return BannedUser::forEmail($user->email)->whereNull('banned_by')->max('created_at');
    }

    /** Qué límite saltó. Con varios en la ruta, manda la API externa. */
    private function throttledType(Request $request): ?ViolationType
    {
        $middleware = $request->route()?->gatherMiddleware() ?? [];

        return match (true) {
            in_array('throttle:external-api', $middleware, true) => ViolationType::ApiAbuse,
            in_array('throttle:comments', $middleware, true),
            in_array('throttle:revisions', $middleware, true)    => ViolationType::RateLimit,
            default                                              => null,
        };
    }

    /** Laravel convierte la AuthorizationException en un 403 HTTP, con la original dentro */
    private function isUnauthorized(Throwable $exception): bool
    {
        return $exception instanceof AuthorizationException || $exception->getPrevious() instanceof AuthorizationException;
    }
}
