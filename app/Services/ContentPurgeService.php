<?php

namespace App\Services;

use App\Enums\ArticleType;
use App\Models\BannedUser;
use App\Models\Claim;
use App\Models\Comment;
use App\Models\EntityRevision;
use App\Models\Media;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * El único que borra posts del todo (artículos de obra). Los archivos se borran después de confirmar
 * la transacción: si falla, no se pierde ninguno.
 *
 * Un post con una reclamación abierta (él o las imágenes de su galería) no se borra: es la prueba.
 * Se queda oculto y la tarea diaria (content:purge) lo reintenta.
 */
class ContentPurgeService
{
    /** Días que un post oculto de un ex editor se conserva antes de borrarse */
    public const RETENTION_DAYS = 30;

    public function __construct(
        private MarkdownService $markdown,
        private ContentHistoryService $history,
        private ContributionExportService $exports,
    ) {}

    /**
     * @param Collection<int, Post> $posts Los que no son artículos de obra se ignoran
     * @return Collection<int, Post> Los que no se han borrado por tener una reclamación abierta
     */
    public function purgePosts(Collection $posts): Collection
    {
        return DB::transaction(function () use ($posts) {
            $locked = Post::withTrashed()->ofArticleType(ArticleType::Work)
                ->whereKey($posts->modelKeys())->with('user')->lockForUpdate()->get();

            $media = Media::query()
                ->where('model_type', (new Post)->getMorphClass())
                ->whereIn('model_id', $locked->modelKeys())
                ->lockForUpdate()->get();

            $claimed = $this->claimed($locked->modelKeys(), $media);
            [$blocked, $purge] = $locked->partition(fn(Post $post) => $claimed->contains($post->id));

            if ($purge->isNotEmpty()) {
                $this->delete($purge, $media->whereIn('model_id', $purge->modelKeys()));
            }

            return $blocked->values()->toBase();
        });
    }

    /**
     * Lo que un ex editor no conserva y lleva RETENTION_DAYS oculto, si ya se generó su ZIP después de
     * ocultarlo. Si falta, se vuelve a pedir en vez de borrar.
     */
    public function purgeFormerEditors(): void
    {
        Post::withTrashed()->awaitingAuthorPurge()
            ->where('hidden_at', '<=', now()->subDays(self::RETENTION_DAYS))
            ->with('user')->get()
            ->groupBy('user_id')
            // Un fallo con un usuario no deja a los demás sin procesar
            ->each(fn(Collection $posts) => rescue(fn() => $this->purgeExported($posts->first()->user, $posts)));
    }

    /** @param EloquentCollection<int, Post> $posts */
    private function purgeExported(User $user, Collection $posts): void
    {
        // Cuenta borrándose o baneo permanente: tienen su propio borrado, y en un baneo no hay ZIP
        if ($user->deletion_requested_at !== null || BannedUser::purgePending($user->email)) {
            return;
        }

        // Sin posts que exportar (todos en la papelera) no hay ZIP que esperar
        $exportable = $this->exports->hasPosts($user);

        $ready = $posts->filter(fn(Post $post) => ! $exportable || $post->trashed()
            || $user->contributions_exported_at?->gte($post->hidden_at));

        if ($ready->count() < $posts->count()) {
            $this->exports->start($user);
        }

        if ($ready->isNotEmpty()) {
            $this->purgePosts(new EloquentCollection($ready->all()));
        }
    }

    /**
     * Posts con una reclamación abierta, sobre ellos o sobre imágenes de su galería.
     *
     * @param int[] $ids
     * @return Collection<int, int>
     */
    private function claimed(array $ids, Collection $media): Collection
    {
        $direct = Post::withTrashed()->whereKey($ids)
            ->whereIn('id', DB::table('claims_post')
                ->whereIn('claims_id', Claim::open()->select('id'))
                ->select('post_id'))
            ->pluck('id');

        $images = DB::table('claims_media')
            ->whereIn('claims_id', Claim::open()->select('id'))
            ->whereIn('media_id', $media->modelKeys())
            ->pluck('media_id');

        return $direct->merge($media->whereIn('id', $images)->pluck('model_id'))->unique();
    }

    /** Dentro de la transacción de purgePosts, en este orden (las claves no dejan borrar el post antes) */
    private function delete(Collection $posts, Collection $media): void
    {
        $ids = $posts->modelKeys();

        // Antes de borrar: las rutas dependen del uuid del autor y del code
        $folders = $posts->flatMap(fn(Post $post) => [$this->markdown->folder($post), $this->history->folder($post)])
            ->filter()->values()->all();

        $this->deleteReports($ids);

        // La reclamación se conserva, sin el vínculo
        DB::table('claims_post')->whereIn('post_id', $ids)->delete();

        EntityRevision::query()->where('revisable_type', (new Post)->getMorphClass())->whereIn('revisable_id', $ids)->delete();
        EntityRevision::forgetPendingCount();

        // Primero se sueltan las respuestas: parent_id no deja borrar a quien las tiene
        Comment::query()->whereIn('post_id', $ids)->toBase()->update(['parent_id' => null]);
        Comment::query()->whereIn('post_id', $ids)->delete();

        // violation_logs: la clave deja su post_id a null
        foreach ($posts as $post) {
            // Sin tocar sus imágenes: Spatie borraría los archivos ya, dentro de la transacción
            $post->deletePreservingMedia();
            $post->forceDelete();
        }

        DB::afterCommit(function () use ($folders, $media) {
            // Al borrar el modelo, Spatie borra los archivos y las reclamaciones guardan su copia (Media::booted).
            // Si algo falla aquí, la tarea semanal de huérfanas lo recoge
            $media->each(fn(Media $item) => rescue(fn() => $item->delete()));

            foreach ($folders as $folder) {
                Storage::disk('local')->deleteDirectory($folder);
            }
        });
    }

    /** Quita los vínculos y borra los reportes que ya no apuntan a ningún post */
    private function deleteReports(array $postIds): void
    {
        $reports = DB::table('reports_post')->whereIn('post_id', $postIds)->pluck('report_id')->unique();

        DB::table('reports_post')->whereIn('post_id', $postIds)->delete();

        $empty = Report::query()->whereKey($reports)->whereDoesntHave('posts', fn($q) => $q->withTrashed())->pluck('id');

        DB::table('reports_media')->whereIn('report_id', $empty)->delete();
        Report::query()->whereKey($empty)->delete();
    }
}
