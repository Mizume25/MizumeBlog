<?php

namespace App\Services;

use App\Enums\ArticleType;
use App\Enums\PostHiddenReason;
use App\Enums\PostType;
use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use App\Notifications\RoleChangedNotification;
use App\Services\Drive\DriveBackupService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Ganar y perder el rol de editor, y qué pasa con sus publicaciones (users.keeps_posts).
 * Las biografías y las páginas del sitio no entran: son de la comunidad y pasan a un administrador.
 * Las faltas no se tocan: darse de baja no las limpia.
 */
class EditorRoleService
{
    public function __construct(
        private FeaturedPostService $featured,
        private DriveBackupService $drive,
        private ContributionExportService $exports,
    ) {}

    /**
     * Baja a usuario, a petición suya o de un administrador. Oculta los borradores y programados y, si no quiere
     * conservarlos, los publicados. Después: Drive, ZIP y correo, fuera de la transacción.
     *
     * @param User $heir Quien se queda las biografías y las páginas del sitio
     * @return int Destacados quitados
     */
    public function revoke(User $user, User $heir, ?string $reason = null, bool $byAdmin = false): int
    {
        $removed = DB::transaction(function () use ($user, $heir, $reason, $byAdmin) {
            $locked = $this->lock($user);

            if (! $locked->hasRoleAtLeast(UserRole::Editor)) {
                return null;
            }

            $locked->markEditorLeft($reason, $byAdmin)->forceFill(['role' => UserRole::User])->save();

            // sync y no setQuota(0): si vuelve a ser editor conserva su cupo
            $removed = $locked->featuredQuotaUsed();
            $this->featured->sync($locked, []);
            $this->handOver($locked, $heir);

            $keeps = $locked->keeps_posts !== false;
            $today = now()->toDateString();

            $this->hide($this->workPosts($locked)
                ->where(fn(Builder $q) => $q->whereNull('hidden_at')->orWhere('hidden_reason', PostHiddenReason::Moderation))
                ->when($keeps, fn(Builder $q) => $q->where(
                    fn(Builder $q) => $q->whereNull('publish_date')->orWhereDate('publish_date', '>', $today),
                )));

            return $removed;
        });

        if ($removed === null) {
            return 0;
        }

        $user->refresh()->unsetRelation('driveConnection');

        // Drive es solo para quien publica: se retira el permiso (su copia se conserva)
        if ($user->driveConnection) {
            $this->drive->disconnect($user->driveConnection);
            $user->unsetRelation('driveConnection');
        }

        $this->exports->start($user);

        $user->notify((new RoleChangedNotification(
            promoted: false,
            byAdmin: $byAdmin,
            reason: $reason,
            keepsPosts: $user->keeps_posts !== false,
            purgeDate: now()->addDays(ContentPurgeService::RETENTION_DAYS),
        ))->locale($user->mailLocale())->afterCommit());

        return $removed;
    }

    /**
     * Sube a editor (o administrador) y vuelve a mostrar lo que se ocultó al irse. Lo ya borrado no vuelve.
     *
     * @param bool $notify Solo desde la tabla de usuarios: la solicitud aceptada tiene su propio correo
     */
    public function grant(User $user, UserRole $role = UserRole::Editor, bool $notify = false): void
    {
        DB::transaction(function () use ($user, $role) {
            $locked = $this->lock($user);
            $locked->forceFill([
                'role' => $role, 'editor_left_at' => null, 'editor_left_reason' => null, 'editor_left_by_admin' => false,
            ])->save();

            $this->unhide($locked, $this->workPosts($locked)->where('hidden_reason', PostHiddenReason::AuthorLeft));
        });

        $user->refresh();

        if ($notify) {
            $user->notify((new RoleChangedNotification(promoted: true))->locale($user->mailLocale())->afterCommit());
        }
    }

    /**
     * Guarda «conservar mis publicaciones». En quien ya no es editor se aplica al momento: al desmarcarla se
     * ocultan sus publicados (y sale el ZIP); al marcarla vuelven. Borradores y programados siguen ocultos.
     */
    public function setKeepsPosts(User $user, bool $keeps): void
    {
        $hidden = DB::transaction(function () use ($user, $keeps) {
            $locked = $this->lock($user);

            if ($locked->keeps_posts === $keeps) {
                return false;
            }

            $locked->forceFill(['keeps_posts' => $keeps])->save();

            if ($locked->hasRoleAtLeast(UserRole::Editor)) {
                return false;
            }

            if ($keeps) {
                $this->unhide($locked, $this->workPosts($locked)
                    ->where('hidden_reason', PostHiddenReason::AuthorLeft)->publishedWhenHidden());

                return false;
            }

            $this->hide($this->workPosts($locked)
                ->whereNotNull('publish_date')->whereDate('publish_date', '<=', now()->toDateString())
                ->where(fn(Builder $q) => $q->whereNull('hidden_at')->orWhere(
                    fn(Builder $q) => $q->where('hidden_reason', PostHiddenReason::Moderation)->publishedWhenHidden(),
                )));

            return true;
        });

        $user->refresh();

        if ($hidden) {
            $this->exports->start($user);
        }
    }

    /** Biografías y páginas del sitio a su nombre, a $heir (la base de datos no las deja sin autor) */
    public function handOver(User $user, User $heir): void
    {
        Post::withTrashed()->ownedBy($user)
            ->where(fn(Builder $q) => $q->whereNotNull('author_id')->orWhere('type', '!=', PostType::Article))
            ->toBase()
            ->update(['user_id' => $heir->id]);
    }

    /**
     * Lo que enseña settings/profile y el diálogo de «Dejar de ser editor»; null para administradores y para
     * quien nunca fue editor y no tiene publicaciones. Sin contar la papelera.
     *
     * @return array{isEditor: bool, keepsPosts: bool, published: int, drafts: int, purgeDays: int, hiddenPending: int}|null
     */
    public function summary(User $user): ?array
    {
        $posts = fn(): Builder => Post::query()->ownedBy($user)->ofArticleType(ArticleType::Work);

        if ($user->isAdmin() || ($user->keeps_posts === null && ! $user->isEditor() && ! $posts()->exists())) {
            return null;
        }

        $today = now()->toDateString();

        return [
            'isEditor'      => $user->isEditor(),
            'keepsPosts'    => $user->keeps_posts !== false,
            'published'     => $posts()->publishPosts()->count(),
            'drafts'        => $posts()->whereNull('hidden_at')
                ->where(fn(Builder $q) => $q->whereNull('publish_date')->orWhereDate('publish_date', '>', $today))
                ->count(),
            'purgeDays'     => ContentPurgeService::RETENTION_DAYS,
            'hiddenPending' => $posts()->awaitingAuthorPurge()->count(),
        ];
    }

    private function lock(User $user): User
    {
        return User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
    }

    /** Sus artículos de obra, también los de la papelera */
    private function workPosts(User $user): Builder
    {
        return Post::withTrashed()->ownedBy($user)->ofArticleType(ArticleType::Work);
    }

    private function hide(Builder $posts): void
    {
        $posts->get()->each(fn(Post $post) => $post->hide(PostHiddenReason::AuthorLeft));
    }

    /** Vuelven a verse, salvo que otra causa los deba mantener ocultos (p. ej. un baneo permanente) */
    private function unhide(User $author, Builder $posts): void
    {
        $posts->get()->each(fn(Post $post) => $post->unhide($post->remainingHiddenReason($author)));
    }
}
