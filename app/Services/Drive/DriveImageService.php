<?php

namespace App\Services\Drive;

use App\Enums\DriveError;
use App\Exceptions\DriveException;
use App\Models\DriveConnection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Trae al servidor una imagen que el usuario ha elegido en su Google Drive.
 *
 * El filtro del Picker está en el navegador, así que no cuenta: aquí se mira el tamaño antes de
 * descargar y, después, el contenido real. SVG no se admite: puede llevar código.
 */
class DriveImageService
{
    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private DriveClient $drive) {}

    /**
     * @param array<int, mixed> $rules Las mismas que una subida desde el ordenador (PostMediaRequest)
     * @return array{contents: string, mime: string}
     * @throws ValidationException
     */
    public function fetch(DriveConnection $connection, string $fileId, array $rules, int $maxKilobytes): array
    {
        try {
            $info = $this->drive->metadata($connection, $fileId);

            if (! isset(self::EXTENSIONS[$info['mime']]) || $info['size'] > $maxKilobytes * 1024) {
                throw ValidationException::withMessages(['file_id' => __('drive.image.invalid')]);
            }

            $contents = $this->drive->download($connection, $fileId);
        } catch (DriveException $e) {
            if ($e->error === DriveError::Auth) {
                $connection->markAsExpired();
            }

            throw ValidationException::withMessages([
                'file_id' => __($e->error === DriveError::Auth ? 'drive.errors.auth' : 'drive.image.failed'),
            ]);
        }

        $path = tempnam(sys_get_temp_dir(), 'drive');
        file_put_contents($path, $contents);

        // La extensión sale del contenido, no del nombre ni de lo que diga Google
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
        $file = new UploadedFile($path, 'imagen.' . (self::EXTENSIONS[$mime] ?? 'bin'), $mime, test: true);
        $valid = Validator::make(['image' => $file], ['image' => $rules])->passes();
        @unlink($path);

        if (! $valid) {
            throw ValidationException::withMessages(['file_id' => __('drive.image.invalid')]);
        }

        return ['contents' => $contents, 'mime' => $mime];
    }
}
