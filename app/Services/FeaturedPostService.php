<?php

namespace App\Services;

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Destacados de un editor: elige él, dentro del límite que le pone un administrador. Se guardan todos a la vez ("Aplicar cambios" en el taller):
 * o se aplica la selección completa o no cambia nada.
 *
 * Destacar y quitar no tocan updated_at: el taller ordena por "última edición".
 */
class FeaturedPostService
{
    /**
     * Deja destacados exactamente estos posts del usuario (ids ya validados en UpdateFeaturedPosts).
     * Los que ya lo estaban conservan su fecha.
     *
     * @param  int[]  $ids
     * @return bool false si supera el límite (no cambia nada)
     */
    public function sync(User $user, array $ids): bool
    {
        return DB::transaction(function () use ($user, $ids) {
            // El límite se comprueba con el usuario bloqueado: dos peticiones a la vez no lo superan
            $owner   = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $current = $owner->featuredPosts()->get();

            $remove = $current->whereNotIn('id', $ids);
            $add    = Post::query()->featurableBy($owner)->whereNull('featured_at')->whereKey($ids)->get();

            $total = $current->count() - $remove->count() + $add->count();

            if ($total > $owner->featured_quota) {
                return false;
            }

            Post::withoutTimestamps(function () use ($remove, $add, $owner) {
                $remove->each(fn(Post $post) => $post->unfeature());
                $add->each(fn(Post $post) => $post->feature());
            });

            return true;
        });
    }

    /**
     * Cambia el límite (solo un administrador). Si el editor tiene más destacados que el nuevo límite,
     * se quitan los que sobran, los primeros por id.
     *
     * @return int Destacados quitados
     */
    public function setQuota(User $user, int $quota): int
    {
        return DB::transaction(function () use ($user, $quota) {
            // Mismo bloqueo que sync(): no puede destacar uno más mientras se recorta
            User::query()->whereKey($user->getKey())->lockForUpdate()->first();
            $user->setFeaturedQuota($quota);

            $excess = $user->featuredQuotaUsed() - $user->featured_quota;

            if ($excess <= 0) {
                return 0;
            }

            return Post::withoutTimestamps(fn() => $user->featuredPosts()->oldest('id')->limit($excess)->get()
                ->each(fn(Post $post) => $post->unfeature())
                ->count());
        });
    }
}
