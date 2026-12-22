<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;

/**
 * Copias de seguridad con spatie/laravel-backup (config/backup.php): un zip con el volcado de la base (.sql)
 * y storage/app (imágenes subidas, .md de los posts y su historial). El código no entra: está en git.
 *
 *   storage/app/private/mizumeblog-backups/AAAA-MM-DD-HH-MM-SS.zip   (disco «local»; otros en BACKUP_DISKS)
 *
 * Programadas cada noche (routes/console.php); a mano, el botón del backoffice o php artisan backup:run.
 * Para restaurar: descomprimir, importar db-dumps/*.sql en la base y copiar public/ y private/ a storage/app.
 */
class BackupService
{
    /** Lo mismo que php artisan backup:run. false si ha fallado (el motivo queda en el log) */
    public function run(): bool
    {
        return Artisan::call('backup:run') === 0;
    }

    /**
     * Copias del primer disco de destino, la más reciente primero.
     *
     * @return array<int, array{name: string, size: int, created_at: string}>
     */
    public function all(): array
    {
        $destination = BackupDestination::create(config('backup.backup.destination.disks')[0], config('backup.backup.name'));

        return $destination->backups()
            ->map(fn(Backup $backup) => [
                'name'       => basename($backup->path()),
                'size'       => (int) $backup->sizeInBytes(),
                'created_at' => $backup->date()->toIso8601String(),
            ])
            ->values()
            ->all();
    }
}
