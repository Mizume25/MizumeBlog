<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;

/**
 * Copia de seguridad a mano desde la pestaña admin del backoffice (BackupService → backup:run)
 */
class BackupController extends Controller
{
    public function store(BackupService $backups): RedirectResponse
    {
        // Base + storage/app: puede tardar más que una petición normal
        set_time_limit(600);

        return $backups->run()
            ? back()->with('success', __('entities.backups.created'))
            : back()->with('error', __('entities.backups.failed'));
    }
}
