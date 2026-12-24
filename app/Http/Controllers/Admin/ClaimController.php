<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimTarget;
use App\Enums\PostType;
use App\Enums\ViolationType;
use App\Http\Controllers\Concerns\SharesBackofficeContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Update\ResolveClaim;
use App\Models\Claim;
use App\Models\Media;
use App\Models\Post;
use App\Notifications\ClaimResolvedNotification;
use App\Services\StrikeService;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Claims del backoffice (solo administradores): ver una reclamación y resolverla.
 *
 * Una claim no se edita ni se reabre. Es solo un canal entre quien reclama (sin cuenta, o con ella)
 * y el administrador: aceptarla o rechazarla deja constancia (estado, quién, cuándo y notas),
 * y la respuesta sale por email con las notas, pero NO toca los posts ni las imágenes reclamados.
 * Si hay que actuar, el admin lo hace a mano.
 */
class ClaimController extends Controller
{
    use SharesBackofficeContext;

    public function show(Request $request, Claim $claim): Response
    {
        $admin = $request->user();

        $claim->load([
            'user:id,uuid,name',
            'reviewer:id,uuid,name',
            // Solo artículos (de obra o de autor): legality, policies y community son páginas del sitio
            // withTrashed: un post borrado después de reclamarlo sigue siendo parte de la auditoría
            'posts' => fn(BelongsToMany $q) => $q->withTrashed()->where('posts.type', PostType::Article)
                ->with(['user:id,uuid,name', 'work', 'author']),
            'media',
            'work',
        ]);

        return Inertia::render('panel/backoffice/claims/show', [
            'claim' => [
                'id'                    => $claim->id,
                'name'                  => $claim->name,
                'email'                 => $claim->email,
                'status'                => $claim->status,
                'message'               => $claim->message,
                'proofs'                => $this->proofs($claim->social_proof_url),
                'created_at'            => $claim->created_at?->format('Y-m-d H:i'),
                'email_verified_at'     => $claim->email_verified_at?->format('Y-m-d H:i'),
                'verification_expires'  => $claim->verification_token_expires_at?->format('Y-m-d H:i'),
                'expired'               => $claim->isExpired(),
                'reviewable'            => $claim->isReviewable(),
                'reviewed_at'           => $claim->reviewed_at?->format('Y-m-d H:i'),
                'resolution_notes'      => $claim->resolution_notes,
                'user'                  => $claim->user?->only(['id', 'uuid', 'name']),
                'reviewer'              => $claim->reviewer?->only(['id', 'uuid', 'name']),
                'target'                => $claim->target,
                'work'                  => $claim->work ? [
                    'id'       => $claim->work->id,
                    'title'    => $claim->work->title,
                    'deleted'  => $claim->work->trashed(),
                    'url'      => $claim->work->trashed() ? null : route('works.show', $claim->work),
                    'edit_url' => $claim->work->trashed() ? null : route('panel.works.edit', $claim->work),
                ] : null,
                'target_url'            => $claim->target_url,
                'good_faith_at'         => $claim->good_faith_at?->format('Y-m-d H:i'),
                'posts'                 => $claim->posts->map(fn(Post $post) => [
                    'id'           => $post->id,
                    'title'        => $post->title,
                    'article_type' => $post->article_type,
                    'subject'      => $post->work?->title ?? $post->author?->display_name,
                    'owner'        => $post->user?->only(['id', 'uuid', 'name']),
                    'published'    => $post->isPublished(),
                    // «Retirar» / «Volver a mostrar» (panel.backoffice.posts.*)
                    'hidden_reason' => $post->hidden_reason,
                    'deleted'      => $post->trashed(),
                    'url'          => $post->trashed() ? null : $post->showUrl($admin),
                ])->values(),
                'media'                 => $claim->media->map(fn(Media $media) => [
                    'id'              => $media->id,
                    'name'            => $media->name,
                    'collection_name' => $media->collection_name,
                    'original_url'    => $media->original_url,
                    'preview_url'     => $media->preview_url,
                    'credit'          => $media->credit,
                ])->values(),
                // Imágenes borradas después de reclamarlas: solo queda su copia
                'removed_media'         => Media::removedFrom('claims_media', 'claims_id', $claim->id),
            ],
            'notesMax' => ResolveClaim::NOTES_MAX,
            ...$this->context(),
        ]);
    }

    public function approve(ResolveClaim $request, Claim $claim, StrikeService $strikes): RedirectResponse
    {
        return $this->resolve($request, $claim, true, $strikes);
    }

    public function reject(ResolveClaim $request, Claim $claim, StrikeService $strikes): RedirectResponse
    {
        return $this->resolve($request, $claim, false, $strikes);
    }

    /**
     * Bloquea la fila: si dos administradores la resuelven a la vez, el segundo ve que ya no está
     * en revisión y recibe un aviso en lugar de sobrescribir la primera resolución.
     */
    private function resolve(ResolveClaim $request, Claim $claim, bool $approve, StrikeService $strikes): RedirectResponse
    {
        $notes = $request->validated('notes');

        $resolved = DB::transaction(function () use ($claim, $request, $notes, $approve) {
            $locked = Claim::whereKey($claim->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isReviewable()) {
                return false;
            }

            $approve
                ? $locked->approve($request->user(), $notes)
                : $locked->reject($request->user(), $notes);

            return true;
        });

        if (! $resolved) {
            return back()->with('error', __('entities.claims.not_reviewable'));
        }

        // Reclamación de un post aceptada: el contenido era de otra persona. Falta al dueño de cada post
        if ($approve && $claim->target === ClaimTarget::Post) {
            foreach ($claim->posts()->withTrashed()->with('user')->get() as $post) {
                $post->user && $strikes->record($post->user, ViolationType::Copyright, $post);
            }
        }

        Notification::route('mail', $claim->email)
            ->notify((new ClaimResolvedNotification($claim->fresh()))->locale($claim->locale));

        return back()->with('success', __($approve ? 'entities.claims.approved' : 'entities.claims.rejected', ['name' => $claim->name]));
    }

    /**
     * Enlaces de prueba que se pueden mostrar: solo http(s). Los escribe quien reclama,
     * así que nunca se pinta un javascript: u otro esquema como enlace.
     *
     * @return string[]
     */
    private function proofs(?array $urls): array
    {
        return collect($urls ?? [])
            ->filter(fn($url) => is_string($url) && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))
            ->values()
            ->all();
    }
}
