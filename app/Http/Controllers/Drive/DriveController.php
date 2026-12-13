<?php

namespace App\Http\Controllers\Drive;

use App\Enums\DriveError;
use App\Enums\DriveStatus;
use App\Exceptions\DriveException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Drive\DriveImageRequest;
use App\Http\Requests\Posts\PostMediaRequest;
use App\Models\DriveConnection;
use App\Services\Drive\DriveBackupService;
use App\Services\Drive\DriveClient;
use App\Services\Drive\DriveImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Google Drive del usuario (settings/drive): conectar, desconectar y guardar una copia de sus posts.
 * Es un permiso aparte del inicio de sesión con Google, que no da acceso a Drive.
 */
class DriveController extends Controller
{
    private const STATE_KEY = 'drive_oauth_state';

    public function __construct(private DriveClient $drive, private DriveBackupService $backups) {}

    public function show(Request $request): Response
    {
        $connection = $request->user()->driveConnection;

        return Inertia::render('settings/drive', [
            'configured' => $this->isConfigured(),
            'postsCount' => fn() => DriveBackupService::postsOf($request->user())->count(),
            'connection' => $connection ? [
                'status'         => $this->statusOf($connection),
                'last_error'     => $connection->last_error,
                'last_backup_at' => $connection->last_backup_at?->format('Y-m-d H:i'),
                'folder_url'     => $connection->folder_id ? "https://drive.google.com/drive/folders/{$connection->folder_id}" : null,
                'progress'       => $connection->batch_id ? Bus::findBatch($connection->batch_id)?->progress() ?? 0 : 0,
            ] : null,
        ]);
    }

    /** Lleva a Google. `state` al azar, en la sesión: el callback solo vale para quien lo ha pedido. */
    public function connect(Request $request): HttpResponse
    {
        abort_unless($this->isConfigured(), 404);

        $state = Str::random(40);
        $request->session()->put(self::STATE_KEY, $state);

        return redirect()->away($this->drive->authUrl($state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $state = $request->session()->pull(self::STATE_KEY);

        if (! is_string($state) || ! hash_equals($state, (string) $request->query('state'))) {
            return to_route('drive.show')->with('error', __('drive.connect.invalid_state'));
        }

        // El usuario ha pulsado Cancelar en Google
        if (! $request->filled('code')) {
            return to_route('drive.show')->with('warning', __('drive.connect.cancelled'));
        }

        try {
            $token = $this->drive->exchange((string) $request->query('code'));
        } catch (DriveException $e) {
            report($e);

            return to_route('drive.show')->with('error', __('drive.connect.failed'));
        }

        // Google deja desmarcar el permiso y continuar
        if (! $token['granted'] || ! $token['refresh_token']) {
            return to_route('drive.show')->with('error', __('drive.connect.not_granted'));
        }

        $request->user()->driveConnection()->updateOrCreate([], [
            'refresh_token' => $token['refresh_token'],
            'status'        => DriveStatus::Connected,
            'last_error'    => null,
        ]);

        return to_route('drive.show')->with('success', __('drive.connect.connected'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($connection = $request->user()->driveConnection) {
            $this->backups->disconnect($connection);
        }

        return to_route('drive.show')->with('success', __('drive.connect.disconnected'));
    }

    public function backup(Request $request): RedirectResponse
    {
        $connection = $request->user()->driveConnection;

        $error = match (true) {
            $connection === null, $connection->isExpired()                  => 'drive.errors.auth',
            $connection->isRunning()                                        => 'drive.backup.running',
            $connection->isCoolingDown()                                    => 'drive.backup.cooldown',
            DriveBackupService::postsOf($request->user())->doesntExist()    => 'drive.backup.no_posts',
            ! $this->backups->start($connection)                            => 'drive.backup.running',
            default                                                         => null,
        };

        return $error
            ? back()->with('error', __($error, ['minutes' => DriveConnection::COOLDOWN_MINUTES]))
            : back()->with('success', __('drive.backup.started'));
    }

    /**
     * Lo que necesita el selector de Google en el navegador: un token de una hora que solo alcanza
     * a los archivos que el usuario elija. Nunca el refresh_token.
     */
    public function picker(Request $request): JsonResponse
    {
        $connection = $request->user()->driveConnection;
        $key = config('services.google_drive.picker_key');

        if (! $this->isConfigured() || ! $key) {
            return response()->json(['message' => __('drive.picker.unavailable')], 503);
        }

        if (! $connection || $connection->isExpired()) {
            return response()->json(['message' => __('drive.errors.auth')], 409);
        }

        try {
            $token = $this->drive->accessToken($connection);
        } catch (DriveException $e) {
            if ($e->error === DriveError::Auth) {
                $connection->markAsExpired();

                return response()->json(['message' => __('drive.errors.auth')], 409);
            }

            return response()->json(['message' => __('drive.picker.unavailable')], 503);
        }

        return response()
            ->json(['token' => $token, 'key' => $key, 'app_id' => config('services.google_drive.project_number')])
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Descarga una imagen elegida en el selector y la devuelve ya validada. El navegador la trata como
     * un archivo más: entra en la galería por la subida de siempre, con sus créditos y condiciones.
     */
    public function image(DriveImageRequest $request, DriveImageService $images): HttpResponse
    {
        $connection = $request->user()->driveConnection;

        if (! $connection || $connection->isExpired()) {
            return response()->json(['message' => __('drive.errors.auth')], 409);
        }

        $image = $images->fetch($connection, $request->validated('file_id'), PostMediaRequest::IMAGE_RULES, PostMediaRequest::MAX_KILOBYTES);

        return response($image['contents'], 200, [
            'Content-Type'           => $image['mime'],
            'Content-Disposition'    => 'attachment',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'no-store, private',
        ]);
    }

    private function isConfigured(): bool
    {
        return filled(config('services.google_drive.client_id')) && filled(config('services.google_drive.client_secret'));
    }

    /** Una copia que se quedó a medias no se enseña como «en marcha» para siempre */
    private function statusOf(DriveConnection $connection): DriveStatus
    {
        return $connection->status === DriveStatus::Running && ! $connection->isRunning()
            ? DriveStatus::Connected
            : $connection->status;
    }
}
