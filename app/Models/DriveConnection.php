<?php

namespace App\Models;

use App\Enums\DriveError;
use App\Enums\DriveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conexión de un usuario con su Google Drive. El token nunca se envía al navegador ni a un job.
 */
class DriveConnection extends Model
{
    /** Minutos entre una copia y la siguiente */
    public const COOLDOWN_MINUTES = 10;

    /** Minutos a partir de los que una copia en marcha se da por perdida (se cayó el worker) */
    public const STALE_MINUTES = 60;

    protected $guarded = [];

    protected $hidden = ['refresh_token'];

    protected function casts(): array
    {
        return [
            'refresh_token'  => 'encrypted',
            'status'         => DriveStatus::class,
            'last_error'     => DriveError::class,
            'started_at'     => 'datetime',
            'last_backup_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->status === DriveStatus::Expired;
    }

    /** Copia en marcha. Una que lleva demasiado tiempo ya no cuenta: se puede empezar otra. */
    public function isRunning(): bool
    {
        return $this->status === DriveStatus::Running
            && $this->started_at?->isAfter(now()->subMinutes(self::STALE_MINUTES));
    }

    public function isCoolingDown(): bool
    {
        return (bool) $this->last_backup_at?->isAfter(now()->subMinutes(self::COOLDOWN_MINUTES));
    }

    public function markAsExpired(): void
    {
        $this->update(['status' => DriveStatus::Expired, 'last_error' => DriveError::Auth]);
    }
}
