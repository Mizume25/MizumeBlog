<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Update\UpdateHomeWorks;
use App\Services\HomeCurationService;
use Illuminate\Http\RedirectResponse;

/**
 * Curación manual de la home (backoffice → Administración): guarda las obras destacadas y su orden.
 * El modo automático se enciende y apaga en ScheduleController.
 */
class HomeWorkController extends Controller
{
    public function update(UpdateHomeWorks $request, HomeCurationService $home): RedirectResponse
    {
        $home->sync($request->validated('works'));

        return back()->with('success', __('entities.home.saved'));
    }
}
