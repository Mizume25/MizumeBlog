<?php

namespace App\Models;

use App\Enums\EditorRequestStatus;
use App\Enums\UserRole;
use App\Enums\ViolationSeverity;
use App\Services\EditorRoleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Solicitud de un usuario para ser editor. La resuelve un administrador en el backoffice:
 * al aceptarla, el usuario pasa a editor. Una vez resuelta no se reabre.
 *
 * @property EditorRequestStatus $status
 * @property Carbon|null $reviewed_at
 */
class EditorRequest extends Model
{
    use MassPrunable;

    public const MESSAGE_MIN = 30;
    public const MESSAGE_MAX = 1000;
    public const REPLY_MAX = 1000;

    /** Días de espera para volver a pedirlo tras un rechazo */
    public const RETRY_DAYS = 30;

    /** Meses que se conserva una solicitud resuelta (política de privacidad) */
    private const KEEP_MONTHS = 12;

    protected $fillable = ['user_id', 'message', 'locale'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'status'      => EditorRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', EditorRequestStatus::Pending);
    }

    /**
     * En qué punto está un usuario, para pintar la página y para validar el envío:
     *
     * guest · editor (ya lo es) · unverified · pending · waiting (rechazada hace poco)
     * strikes (faltas medias o severas activas) · open (puede pedirlo)
     *
     * @return array{state: string, request: self|null}
     */
    public static function stateFor(?User $user): array
    {
        $last = $user ? static::where('user_id', $user->id)->latest('id')->first() : null;

        $state = match (true) {
            $user === null                                        => 'guest',
            $user->hasRoleAtLeast(UserRole::Editor)               => 'editor',
            ! $user->hasVerifiedEmail()                           => 'unverified',
            $last?->status === EditorRequestStatus::Pending       => 'pending',
            (bool) $last?->retryAt()?->isFuture()                 => 'waiting',
            ViolationLog::forUser($user)->active()
                ->where('severity', '!=', ViolationSeverity::Light)->exists() => 'strikes',
            default                                               => 'open',
        };

        return ['state' => $state, 'request' => $last];
    }

    /** Cuándo puede volver a pedirlo; null si no la han rechazado */
    public function retryAt(): ?Carbon
    {
        return $this->status === EditorRequestStatus::Rejected
            ? $this->reviewed_at?->copy()->addDays(self::RETRY_DAYS)
            : null;
    }

    /** Acepta o rechaza. Devuelve false si otro administrador ya la había resuelto. */
    public function resolve(User $admin, bool $accept, ?string $reply): bool
    {
        return DB::transaction(function () use ($admin, $accept, $reply) {
            $locked = static::whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== EditorRequestStatus::Pending) {
                return false;
            }

            $this->forceFill([
                'status'      => $accept ? EditorRequestStatus::Accepted : EditorRequestStatus::Rejected,
                'reply'       => $reply,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ])->save();

            // Solo sube de usuario a editor: a un administrador no le baja el rol
            if ($accept && ! $this->user->hasRoleAtLeast(UserRole::Editor)) {
                // Vuelven a verse los posts que tuviera ocultos. Su correo es el de la solicitud
                app(EditorRoleService::class)->grant($this->user);
            }

            return true;
        });
    }

    public function prunable(): Builder
    {
        return static::where('reviewed_at', '<=', now()->subMonths(self::KEEP_MONTHS));
    }
}
