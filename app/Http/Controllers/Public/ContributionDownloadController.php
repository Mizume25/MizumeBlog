<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\ContributionExportService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Descarga del ZIP de contribuciones con el enlace firmado del correo (middleware signed) */
class ContributionDownloadController extends Controller
{
    public function __invoke(string $uuid, ContributionExportService $exports): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($exports->path($uuid)), 404);

        return Storage::disk('local')->download($exports->path($uuid), 'mizumeblog-contribuciones.zip');
    }
}
