<?php

namespace App\Http\Controllers\Auto;

use App\Http\Controllers\Controller;
use App\Models\Work;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    const DAYS = 2;

    /** Obras que se ponen en la home en cada rotación */
    const HOME_WORKS = 3;


    public function onHome(bool $booted): Collection
    {
        if (!$booted) abort(404);

        return DB::transaction(function () {
            $current = Work::onHome()->get();

            // Nunca obras para adultos en la home
            $next = Work::verified()
                ->forEveryone()
                ->whereKeyNot($current->modelKeys())
                ->inRandomOrder()
                ->take(self::HOME_WORKS)
                ->get();

            // Pocas obras nuevas: se completa con las que ya estaban (también al azar)
            if ($next->count() < self::HOME_WORKS) {
                $next = $next->concat($current->shuffle()->take(self::HOME_WORKS - $next->count()));
            }

            $current->each->hideFromHome();


            return $next->values()->map(function (Work $work, int $order) {
                $work = $work->fresh();
                $work->showOnHome($order);

                return $work;
            });
        });
    }
}
