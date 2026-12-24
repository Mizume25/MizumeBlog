<?php

namespace App\Jobs\Drive;

use App\Models\DriveConnection;
use App\Models\Post;
use App\Services\Drive\DriveBackupService;
use App\Services\Drive\DriveClient;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Throwable;

/** Crea la carpeta provisional y lanza un job por post. */
class StartDriveBackup extends DriveJob
{
    public function __construct(public int $connectionId) {}

    public function handle(DriveClient $drive, DriveBackupService $backups): void
    {
        $this->attempt($this->connectionId, function (DriveConnection $connection) use ($drive, $backups) {
            // De un intento anterior o de una copia que se quedó a medias
            $backups->dropPending($connection);

            $posts = DriveBackupService::postsOf($connection->user)->get(['id', 'publish_date', 'hidden_at']); // hidden_at: los ocultos van a Borradores
            $root = $drive->createFolder($connection, DriveBackupService::PENDING_NAME);
            $connection->update(['pending_folder_id' => $root]);

            $folders = [];
            foreach (['pdf' => 'PDFs', 'md' => 'Markdown'] as $format => $name) {
                $folder = $drive->createFolder($connection, $name, $root);
                $folders[$format] = [
                    'published' => $folder,
                    // Sin borradores no se crea la subcarpeta
                    'draft'     => $posts->contains(fn(Post $post) => ! $post->isPublished())
                        ? $drive->createFolder($connection, 'Borradores', $folder)
                        : null,
                ];
            }

            $connectionId = $connection->id;
            $previous = $connection->folder_id;

            $batch = Bus::batch($posts->map(fn(Post $post) => new BackupPostToDrive($connectionId, $post->id, array_map(
                fn(array $folder) => $post->isPublished() ? $folder['published'] : $folder['draft'],
                $folders,
            )))->all())
                ->name("drive-backup-{$connectionId}")
                // Antes de empezar: con ella se calcula el progreso y se puede cancelar
                ->before(fn(Batch $batch) => DriveConnection::whereKey($connectionId)->update(['batch_id' => $batch->id]))
                ->then(fn() => FinishDriveBackup::dispatch($connectionId, $root, $previous))
                ->catch(fn(Batch $batch, Throwable $e) => self::abort($connectionId, $e));

            $batch->dispatch();
        });
    }

    public function failed(?Throwable $e): void
    {
        self::abort($this->connectionId, $e);
    }
}
