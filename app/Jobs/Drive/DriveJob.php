<?php

namespace App\Jobs\Drive;

use App\Enums\DriveError;
use App\Exceptions\DriveException;
use App\Models\DriveConnection;
use App\Services\Drive\DriveBackupService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Base de los jobs de la copia en Drive. Reciben ids, nunca el token.
 */
abstract class DriveJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** Menor que retry_after (90): si no, la cola lo lanzaría otra vez mientras sigue en marcha */
    public int $timeout = 80;

    /** @var int[] Espera creciente: límites de Google y cortes */
    public array $backoff = [10, 30, 60, 120];

    /**
     * Ejecuta $work si la conexión sigue ahí. Solo se reintentan los errores pasajeros.
     *
     * @param callable(DriveConnection): void $work
     */
    protected function attempt(int $connectionId, callable $work): void
    {
        // Desconectado mientras tanto: no queda nada que hacer
        if (! $connection = DriveConnection::with('user')->find($connectionId)) {
            return;
        }

        try {
            $work($connection);
        } catch (DriveException $e) {
            if ($e->isTemporary()) {
                throw $e;
            }

            $this->fail($e);
        }
    }

    protected static function abort(int $connectionId, ?Throwable $e): void
    {
        if ($connection = DriveConnection::find($connectionId)) {
            app(DriveBackupService::class)->abort($connection, $e instanceof DriveException ? $e->error : DriveError::Unknown);
        }
    }
}
