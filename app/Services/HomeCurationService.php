<?php

namespace App\Services;

use App\Models\Post;
use App\Models\ScheduledTask;
use App\Models\Work;
use Illuminate\Support\Facades\DB;

/**
 * Obras destacadas de la home (works.home_at / home_order).
 *
 * - sync(): guardado manual desde el backoffice (ids en el orden de la lista)
 * - automatic(): la elige el sistema; la lanza el scheduler mientras la tarea esté encendida
 */
class HomeCurationService
{
    /** Obras que elige el modo automático */
    public const AUTO_LIMIT = 6;

    /** Ventana de actividad del modo automático */
    public const AUTO_DAYS = 30;

    /**
     * Deja en la home exactamente estas obras, en este orden. El resto sale.
     * Las que ya estaban conservan su home_at (desde cuándo están); las nuevas entran ahora.
     *
     * @param  int[]  $ids
     */
    public function sync(array $ids): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        DB::transaction(function () use ($ids) {
            // Salen las que no están en la lista y, aunque estén, las obras para adultos
            Work::query()->whereNotNull('home_at')
                ->where(fn($q) => $q->whereNotIn('id', $ids)->orWhere('is_adult', true))
                ->update(['home_at' => null, 'home_order' => null]);

            // Las obras para adultos nunca entran en la home
            $works = Work::query()->forEveryone()->whereKey($ids)->get()->keyBy('id');

            foreach ($ids as $order => $id) {
                $works->get($id)?->showOnHome($order);
            }
        });
    }

    /**
     * Selección automática: las obras con más actividad.
     * Criterio: publicaciones publicadas en los últimos AUTO_DAYS días y, a igualdad,
     * la publicación más reciente. Si ninguna obra tiene publicaciones, la home no se toca.
     *
     * @return int[] ids elegidos, en su orden
     */
    public function automatic(): array
    {
        $since = now()->subDays(self::AUTO_DAYS)->toDateString();

        $ids = Work::query()
            ->forEveryone()
            ->whereHas('posts', fn ($q) => $q->publishPosts())
            ->withCount(['posts as recent_posts' => fn ($q) => $q->publishPosts()->whereDate('publish_date', '>=', $since)])
            ->withMax(['posts as last_publish' => fn ($q) => $q->publishPosts()], 'publish_date')
            ->orderByDesc('recent_posts')
            ->orderByDesc('last_publish')
            ->orderBy('id')
            ->limit(self::AUTO_LIMIT)
            ->pluck('id')
            ->all();

        if ($ids) {
            $this->sync($ids);
        }

        ScheduledTask::for(ScheduledTask::HOME_WORKS)->markRun();

        return $ids;
    }
}
