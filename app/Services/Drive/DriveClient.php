<?php

namespace App\Services\Drive;

use App\Enums\DriveError;
use App\Exceptions\DriveException;
use App\Models\DriveConnection;
use Closure;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;

/**
 * Único sitio que habla con Google. En los tests se sustituye: nunca se llama a Google de verdad.
 *
 * Permiso `drive.file`: solo alcanza a los archivos que crea la web o que el usuario elige en el Picker.
 * Todos los errores salen como DriveException.
 */
class DriveClient
{
    private const FOLDER = 'application/vnd.google-apps.folder';

    /** Segundos por petición: un job hace varias y debe acabar antes que el retry_after de la cola (90) */
    private const TIMEOUT = 25;

    // --- Permiso ---

    public function authUrl(string $state): string
    {
        $client = $this->client();
        $client->setScopes([Drive::DRIVE_FILE]);
        $client->setState($state);
        // Las dos cosas hacen falta para que Google devuelva siempre el refresh_token
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        return $client->createAuthUrl();
    }

    /** @return array{refresh_token: ?string, granted: bool} granted: el usuario no ha desmarcado el permiso */
    public function exchange(string $code): array
    {
        $token = $this->call(fn() => $this->client()->fetchAccessTokenWithAuthCode($code));
        $this->assertToken($token);

        return [
            'refresh_token' => $token['refresh_token'] ?? null,
            'granted'       => in_array(Drive::DRIVE_FILE, explode(' ', $token['scope'] ?? ''), true),
        ];
    }

    public function revoke(string $refreshToken): void
    {
        $this->call(fn() => $this->client()->revokeToken($refreshToken));
    }

    /** Token de una hora para el Picker del navegador */
    public function accessToken(DriveConnection $connection): string
    {
        return $this->authorized($connection)->getAccessToken()['access_token'];
    }

    // --- Archivos ---

    public function createFolder(DriveConnection $connection, string $name, ?string $parent = null): string
    {
        return $this->files($connection, fn(Drive $drive) => $drive->files->create(
            new DriveFile(['name' => $name, 'mimeType' => self::FOLDER, 'parents' => $parent ? [$parent] : null]),
            ['fields' => 'id'],
        ))->getId();
    }

    public function upload(DriveConnection $connection, string $parent, string $name, string $contents, string $mime): void
    {
        $this->files($connection, fn(Drive $drive) => $drive->files->create(
            new DriveFile(['name' => $name, 'parents' => [$parent]]),
            ['data' => $contents, 'mimeType' => $mime, 'uploadType' => 'multipart', 'fields' => 'id'],
        ));
    }

    public function rename(DriveConnection $connection, string $id, string $name): void
    {
        $this->files($connection, fn(Drive $drive) => $drive->files->update($id, new DriveFile(['name' => $name]), ['fields' => 'id']));
    }

    /** Siempre por id, nunca por nombre. Si el usuario ya lo borró en su Drive, no pasa nada. */
    public function delete(DriveConnection $connection, string $id): void
    {
        try {
            $this->files($connection, fn(Drive $drive) => $drive->files->delete($id));
        } catch (DriveException $e) {
            if ($e->error !== DriveError::NotFound) {
                throw $e;
            }
        }
    }

    /** @return array{name: string, mime: string, size: int} */
    public function metadata(DriveConnection $connection, string $id): array
    {
        $file = $this->files($connection, fn(Drive $drive) => $drive->files->get($id, ['fields' => 'name,mimeType,size']));

        return ['name' => (string) $file->getName(), 'mime' => (string) $file->getMimeType(), 'size' => (int) $file->getSize()];
    }

    public function download(DriveConnection $connection, string $id): string
    {
        return $this->files($connection, fn(Drive $drive) => $drive->files->get($id, ['alt' => 'media']))->getBody()->getContents();
    }

    // --- Interno ---

    private function client(): Client
    {
        $client = new Client();
        $client->setClientId(config('services.google_drive.client_id'));
        $client->setClientSecret(config('services.google_drive.client_secret'));
        $client->setRedirectUri(route('drive.callback'));
        $client->setHttpClient(new HttpClient([
            'base_uri'        => 'https://www.googleapis.com',
            'http_errors'     => false,
            'connect_timeout' => 10,
            'timeout'         => self::TIMEOUT,
        ]));

        return $client;
    }

    private function authorized(DriveConnection $connection): Client
    {
        $client = $this->client();
        $this->assertToken($this->call(fn() => $client->fetchAccessTokenWithRefreshToken($connection->refresh_token)));

        return $client;
    }

    private function files(DriveConnection $connection, Closure $request): mixed
    {
        $drive = new Drive($this->authorized($connection));

        return $this->call(fn() => $request($drive));
    }

    private function assertToken(array $token): void
    {
        if (isset($token['access_token'])) {
            return;
        }

        // invalid_grant: permiso retirado, caducado o código ya usado
        throw new DriveException(($token['error'] ?? null) === 'invalid_grant' ? DriveError::Auth : DriveError::Unknown);
    }

    private function call(Closure $request): mixed
    {
        try {
            return $request();
        } catch (GoogleServiceException $e) {
            throw new DriveException($this->classify($e->getCode(), $e->getErrors()[0]['reason'] ?? ''), $e->getCode());
        } catch (ConnectException) {
            throw new DriveException(DriveError::Temporary);
        } catch (RequestException $e) {
            $status = $e->getResponse()?->getStatusCode() ?? 0;
            throw new DriveException($this->classify($status, ''), $status);
        }
    }

    private function classify(int $status, string $reason): DriveError
    {
        return match (true) {
            $reason === 'storageQuotaExceeded'                                    => DriveError::Quota,
            in_array($reason, ['rateLimitExceeded', 'userRateLimitExceeded'], true),
            $status === 429, $status >= 500                                      => DriveError::Temporary,
            $status === 401                                                       => DriveError::Auth,
            $status === 404                                                       => DriveError::NotFound,
            default                                                               => DriveError::Unknown,
        };
    }
}
