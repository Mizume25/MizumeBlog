<?php

namespace App\Jobs\Drive;

use App\Enums\DriveStatus;
use App\Models\DriveConnection;
use App\Services\Drive\DriveBackupService;
use App\Services\Drive\DriveClient;
use Throwable;

/** Todo está subido: la carpeta nueva pasa a ser la copia y se borra la antigua. */
class FinishDriveBackup extends DriveJob
{
    public function __construct(public int $connectionId, public string $folderId, public ?string $previousId) {}

    public function handle(DriveClient $drive): void
    {
        $this->attempt($this->connectionId, function (DriveConnection $connection) use ($drive) {
            // Si es un reintento, la copia nueva ya puede estar guardada: solo falta borrar la antigua
            if ($connection->folder_id !== $this->folderId) {
                // Otra copia la ha sustituido (esta se dio por perdida)
                if ($connection->pending_folder_id !== $this->folderId) {
                    return;
                }

                $drive->rename($connection, $this->folderId, DriveBackupService::FOLDER_NAME);

                $connection->update([
                    'folder_id'         => $this->folderId,
                    'pending_folder_id' => null,
                    'batch_id'          => null,
                    'started_at'        => null,
                    'status'            => DriveStatus::Connected,
                    'last_backup_at'    => now(),
                    'last_error'        => null,
                ]);
            }

            if ($this->previousId && $this->previousId !== $this->folderId) {
                $drive->delete($connection, $this->previousId);
            }
        });
    }

    public function failed(?Throwable $e): void
    {
        // Con la copia nueva ya guardada, solo ha fallado borrar la antigua: la copia es válida
        if (DriveConnection::whereKey($this->connectionId)->value('folder_id') !== $this->folderId) {
            self::abort($this->connectionId, $e);
        }
    }
}
