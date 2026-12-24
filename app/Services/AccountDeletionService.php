<?php

namespace App\Services;

use App\Enums\ArticleType;
use App\Enums\MediaType;
use App\Enums\PostHiddenReason;
use App\Models\BannedUser;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Post;
use App\Models\Quote;
use App\Models\Report;
use App\Models\User;
use App\Services\Drive\DriveBackupService;
use Illuminate\Support\Facades\DB;

/**
 * Borrar una cuenta, a petición suya o de un administrador: se pide (request), se le envía el ZIP y, cuando
 * está listo, se borra (finish). Las fichas y las reclamaciones se quedan; sus baneos por correo, también.
 */
class AccountDeletionService
{
    public function __construct(
        private ContributionExportService $exports,
        private ContentPurgeService $purge,
        private EditorRoleService $roles,
        private DriveBackupService $drive,
    ) {}

    /**
     * Desde aquí no puede entrar y sus posts no se ven. Sin posts que exportar (o con un borrado por baneo
     * pendiente, que no lleva ZIP) se borra en el momento. Quien tenga sesión propia debe cerrarla antes.
     */
    public function request(User $user): void
    {
        $started = DB::transaction(function () use ($user) {
            $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            if (! $locked || $locked->isAdmin() || $locked->deletion_requested_at !== null) {
                return false;
            }

            $locked->forceFill(['deletion_requested_at' => now()])->save();

            Post::withTrashed()->ownedBy($locked)->ofArticleType(ArticleType::Work)->whereNull('hidden_at')->get()
                ->each(fn(Post $post) => $post->hide(PostHiddenReason::AccountDeletion));

            $this->forgetSessions($locked);

            return true;
        });

        if (! $started) {
            return;
        }

        $user->refresh();
        $this->disconnectDrive($user);

        if (! $this->exports->start($user)) {
            $this->finish($user);
        }
    }

    /**
     * Borra la cuenta pedida. Nunca la de un administrador.
     *
     * @return bool false si no se ha borrado: no estaba pedida o tiene un post con una reclamación abierta
     */
    public function finish(User $user): bool
    {
        if (! $fresh = $this->deletable($user->getKey())) {
            return false;
        }

        // Llama a Google: fuera de la transacción
        $this->disconnectDrive($fresh);

        return DB::transaction(function () use ($user) {
            if (! $user = $this->deletable($user->getKey(), lock: true)) {
                return false;
            }

            $posts = Post::withTrashed()->ownedBy($user)->ofArticleType(ArticleType::Work)->get();

            if ($this->purge->purgePosts($posts)->isNotEmpty()) {
                return false;
            }

            $heir = User::primaryAdminOrFail();

            Comment::purgeThreadsOf($user);
            $this->roles->handOver($user, $heir);
            Quote::where('user_id', $user->id)->toBase()->update(['user_id' => $heir->id]);
            Report::where('resolved_by', $user->id)->toBase()->update(['resolved_by' => $heir->id]);
            BannedUser::where('banned_by', $user->id)->toBase()->update(['banned_by' => $heir->id]);
            // Ya no queda contenido que borrar por un baneo; el bloqueo del correo sigue
            BannedUser::forEmail($user->email)->update(['purge_at' => null]);
            $this->removeLibrary($user, $heir);

            // Sin clave foránea hacia users
            DB::table('personal_access_tokens')
                ->where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $this->forgetSessions($user);

            // Sin tocar archivos dentro de la transacción (ver removeLibrary). El resto lo hacen las claves
            $user->deletePreservingMedia();

            return true;
        });
    }

    /** Cuentas pedidas hace más de un día que no terminaron: ZIP fallido o reclamación abierta (content:purge) */
    public function retryPending(): void
    {
        User::query()->where('deletion_requested_at', '<=', now()->subDay())->get()
            ->each(fn(User $user) => rescue(function () use ($user) {
                // Con el ZIP ya hecho no se reenvía: solo queda borrar
                if ($user->contributions_exported_at?->gte($user->deletion_requested_at) || ! $this->exports->start($user)) {
                    $this->finish($user);
                }
            }));
    }

    private function deletable(int $id, bool $lock = false): ?User
    {
        $user = User::query()->when($lock, fn($q) => $q->lockForUpdate())->find($id);

        return $user && ! $user->isAdmin() && $user->deletion_requested_at !== null ? $user : null;
    }

    /**
     * Imágenes que subió a la mediateca y nadie usa: se borran al confirmar. Con una reclamación abierta son la
     * prueba: pasan al administrador.
     */
    private function removeLibrary(User $user, User $heir): void
    {
        $library = Media::query()
            ->where('model_type', $user->getMorphClass())
            ->where('model_id', $user->id)
            ->where('collection_name', MediaType::Library->value)
            ->get();

        [$claimed, $free] = $library->partition(fn(Media $media) => $media->claims()->open()->exists());

        Media::query()->whereKey($claimed->modelKeys())->toBase()->update(['model_id' => $heir->id]);

        DB::afterCommit(fn() => $free->each(fn(Media $media) => rescue(fn() => $media->delete())));
    }

    private function forgetSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
        }

        // «Recordarme» deja de valer
        User::query()->whereKey($user->id)->toBase()->update(['remember_token' => null]);
    }

    private function disconnectDrive(User $user): void
    {
        if ($connection = $user->driveConnection()->first()) {
            $this->drive->disconnect($connection);
            $user->unsetRelation('driveConnection');
        }
    }
}
