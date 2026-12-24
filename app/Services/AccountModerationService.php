<?php

namespace App\Services;

use App\Enums\ArticleType;
use App\Enums\PostHiddenReason;
use App\Enums\UserRole;
use App\Models\BannedUser;
use App\Models\Comment;
use App\Models\EntityRevision;
use App\Models\Post;
use App\Models\User;
use App\Notifications\BannedNotification;
use App\Services\Drive\DriveBackupService;
use Illuminate\Support\Facades\DB;

/**
 * Baneos puestos por un administrador y borrado del contenido de los permanentes (manuales y automáticos).
 * El temporal no toca nada. El permanente oculta los posts ya y lo borra todo a los 30 días; hasta entonces
 * el rol no cambia, así que levantarlo lo deja como estaba. No hay ZIP.
 */
class AccountModerationService
{
    public function __construct(
        private StrikeService $strikes,
        private ContentPurgeService $purge,
        private EditorRoleService $roles,
        private DriveBackupService $drive,
    ) {}

    /**
     * Sustituye al temporal que hubiera: nunca quedan dos en vigor. Uno permanente no se cambia (BanUser lo valida).
     *
     * @param int|null $days Duración; null = permanente
     */
    public function ban(User $user, User $admin, string $reason, ?int $days): BannedUser
    {
        $ban = DB::transaction(function () use ($user, $admin, $reason, $days) {
            // El mismo bloqueo que las faltas (StrikeService::record): no se crean dos a la vez
            User::query()->whereKey($user->getKey())->lockForUpdate()->value('id');

            $active = BannedUser::activeFor($user->email);

            if ($active?->isPermanent()) {
                return $active;
            }

            BannedUser::forEmail($user->email)->active()->update(['expires_at' => now()]);

            $ban = BannedUser::create([
                'email'      => $user->email,
                'reason'     => $reason,
                'banned_by'  => $admin->id,
                'expires_at' => $days === null ? null : now()->addDays($days),
            ]);

            if ($days === null) {
                $ban->schedulePurge($user);
            }

            return $ban;
        });

        if ($ban->wasRecentlyCreated) {
            $user->notify((new BannedNotification($ban))->locale($user->mailLocale())->afterCommit());
        }

        return $ban;
    }

    /** Levanta el baneo (StrikeService::lift): también da por caducadas sus faltas */
    public function unban(User $user): void
    {
        $this->strikes->lift($user);
    }

    /** Contenido de los permanentes cuyo plazo ha vencido (content:purge) */
    public function purgeExpired(): void
    {
        BannedUser::query()->active()->where('purge_at', '<=', now())->get()
            // Un fallo con uno no deja a los demás sin procesar
            ->each(fn(BannedUser $ban) => rescue(fn() => $this->purgeContent($ban)));
    }

    /**
     * Borra sus publicaciones y comentarios, deja sus tickets pendientes sin autor y le quita el rol. La cuenta,
     * las faltas y el bloqueo se conservan. Con algún post reclamado, purge_at se queda para reintentarlo.
     */
    private function purgeContent(BannedUser $ban): void
    {
        $user = User::firstWhere('email', $ban->email);

        // Sin cuenta (o ascendido a administrador) no hay nada que borrar
        if (! $user || $user->isAdmin()) {
            $ban->forceFill(['purge_at' => null])->save();

            return;
        }

        // Cuenta borrándose: se encarga AccountDeletionService
        if ($user->deletion_requested_at !== null) {
            return;
        }

        // Llama a Google: fuera de la transacción
        if ($connection = $user->driveConnection) {
            $this->drive->disconnect($connection);
            $user->unsetRelation('driveConnection');
        }

        DB::transaction(function () use ($ban, $user) {
            $posts = Post::withTrashed()->ownedBy($user)->ofArticleType(ArticleType::Work)->get();
            $posts->whereNull('hidden_at')->each(fn(Post $post) => $post->hide(PostHiddenReason::Banned));

            $blocked = $this->purge->purgePosts($posts);

            Comment::purgeThreadsOf($user);
            EntityRevision::query()->pending()->where('user_id', $user->id)->update(['user_id' => null]);
            $this->roles->handOver($user, User::primaryAdminOrFail());

            if ($user->hasRoleAtLeast(UserRole::Editor)) {
                $user->markEditorLeft($ban->reason, byAdmin: true);
            }

            $user->forceFill(['role' => UserRole::User])->save();

            if ($blocked->isEmpty()) {
                $ban->forceFill(['purge_at' => null])->save();
            }
        });
    }
}
