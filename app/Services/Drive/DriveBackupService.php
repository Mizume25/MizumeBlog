<?php

namespace App\Services\Drive;

use App\Enums\DriveError;
use App\Enums\DriveStatus;
use App\Enums\PostType;
use App\Exceptions\DriveException;
use App\Jobs\Drive\StartDriveBackup;
use App\Models\DriveConnection;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Bus;

/**
 * Copia de los posts de un usuario en su Google Drive:
 *
 *   MizumeBlog - Copia de seguridad/
 *   ├── PDFs/      titulo-12-es.pdf … y Borradores/
 *   └── Markdown/  titulo-12-es.md  … y Borradores/
 *
 * Cada copia sustituye a la anterior, pero la antigua no se borra hasta que la nueva está completa:
 * StartDriveBackup (carpeta provisional) → un BackupPostToDrive por post → FinishDriveBackup (cambio).
 * Si algo falla, abort() borra la provisional y la antigua sigue intacta.
 */
class DriveBackupService
{
    public const FOLDER_NAME = 'MizumeBlog - Copia de seguridad';
    public const PENDING_NAME = 'MizumeBlog - Copia de seguridad (en curso)';

    public function __construct(private DriveClient $drive) {}

    /** Artículos del usuario, publicados o no. Las páginas del sitio (legal, políticas) no son suyas. */
    public static function postsOf(User $user): Builder
    {
        return Post::query()->where('user_id', $user->id)->where('type', PostType::Article);
    }

    /** @return bool false si ya hay una copia en marcha */
    public function start(DriveConnection $connection): bool
    {
        // Una sola consulta: dos clics a la vez no empiezan dos copias
        $started = DriveConnection::whereKey($connection->id)
            ->where(fn(Builder $query) => $query
                ->where('status', DriveStatus::Connected)
                ->orWhere(fn(Builder $stale) => $stale
                    ->where('status', DriveStatus::Running)
                    ->where('started_at', '<=', now()->subMinutes(DriveConnection::STALE_MINUTES))))
            ->update([
                'status'     => DriveStatus::Running,
                'started_at' => now(),
                'batch_id'   => null,
                'last_error' => null,
                'updated_at' => now(),
            ]);

        if ($started === 0) {
            return false;
        }

        StartDriveBackup::dispatch($connection->id);

        return true;
    }

    /** La copia ha fallado: fuera lo que se había subido. La anterior (folder_id) no se toca. */
    public function abort(DriveConnection $connection, DriveError $error): void
    {
        if ($connection->batch_id) {
            Bus::findBatch($connection->batch_id)?->cancel();
        }

        $this->dropPending($connection);

        $connection->update([
            'status'     => $error === DriveError::Auth ? DriveStatus::Expired : DriveStatus::Connected,
            'batch_id'   => null,
            'started_at' => null,
            'last_error' => $error,
        ]);
    }

    /** Borra la carpeta provisional. Si no se puede, queda en el Drive del usuario: no es motivo de error. */
    public function dropPending(DriveConnection $connection): void
    {
        if (! $connection->pending_folder_id) {
            return;
        }

        try {
            $this->drive->delete($connection, $connection->pending_folder_id);
        } catch (DriveException $e) {
            report($e);
        }

        $connection->update(['pending_folder_id' => null]);
    }

    /** Revoca el permiso en Google y borra la conexión. La copia que ya está en su Drive es suya: no se toca. */
    public function disconnect(DriveConnection $connection): void
    {
        if ($connection->batch_id) {
            Bus::findBatch($connection->batch_id)?->cancel();
        }

        $this->dropPending($connection);

        try {
            $this->drive->revoke($connection->refresh_token);
        } catch (DriveException $e) {
            // Ya retirado o Google no responde: aquí se borra igualmente
            report($e);
        }

        $connection->delete();
    }
}
