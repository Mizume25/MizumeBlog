<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScheduledTask;
use App\Services\HomeCurationService;
use Illuminate\Http\RedirectResponse;

/**
 * Interruptores de las tareas automáticas del backoffice.
 *
 * Mientras booted = true, el scheduler (routes/console.php) ejecuta la tarea en cada pasada;
 * al apagarla pasa a manual y nunca se ejecuta sola.
 */
class ScheduleController extends Controller
{
    /**
     * Home automática: encender / apagar.
     * Al encenderla se ejecuta en el momento, para no esperar a la siguiente pasada.
     */
    public function homeWorks(HomeCurationService $home): RedirectResponse
    {
        $task = ScheduledTask::for(ScheduledTask::HOME_WORKS)->toggle();

        if ($task->booted) {
            $home->automatic();
        }

        return back()->with('success', __($task->booted ? 'entities.home.automatic_on' : 'entities.home.automatic_off'));
    }
}
