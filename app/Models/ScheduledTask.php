<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Interruptor de una tarea automática (scheduled_tasks).
 *
 * booted = true  → el scheduler la ejecuta en cada pasada (routes/console.php)
 * booted = false → manual: nunca se ejecuta sola
 */
class ScheduledTask extends Model
{
    /** Selección automática de las obras de la home (HomeCurationService::automatic) */
    public const HOME_WORKS = 'home_works';

    protected $fillable = ['key', 'booted'];

    protected function casts(): array
    {
        return [
            'booted'      => 'boolean',
            'last_run_at' => 'datetime',
        ];
    }

    /** La tarea por su clave; si no existe aún, se crea en manual */
    public static function for(string $key): self
    {
        return static::firstOrCreate(['key' => $key], ['booted' => false]);
    }

    public static function isBooted(string $key): bool
    {
        return (bool) static::where('key', $key)->value('booted');
    }

    public function toggle(): self
    {
        $this->forceFill(['booted' => ! $this->booted])->save();

        return $this;
    }

    public function markRun(): void
    {
        $this->forceFill(['last_run_at' => now()])->save();
    }
}
