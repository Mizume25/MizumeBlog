<?php

namespace App\Http\Controllers\Public;

use App\Enums\ClaimStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreClaim;
use App\Models\Claim;
use App\Models\Media;
use App\Models\Post;
use App\Notifications\ClaimVerificationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reclamaciones públicas: el formulario para enviarlas y la verificación del email.
 *
 * Una claim solo se crea: no se edita ni se borra. Quien reclama la envía sobre un post publicado
 * (y, si quiere, sobre imágenes de su galería); el administrador la recibe en el backoffice
 * (Admin\ClaimController), donde la acepta o la rechaza.
 */
class ClaimController extends Controller
{
    /**
     * Formulario de reclamación. Se entra desde el sidebar (sin post) o desde un post (?post={id}).
     * Al elegir otro post, la página recarga solo `post` y `media` (la galería de ese post).
     */
    public function create(Request $request): Response
    {
        $post = Post::claimable()->with(['work', 'author'])->find($request->integer('post'));
        $user = $request->user();

        return Inertia::render('forms/claim', [
            // Lista para elegir: solo lo necesario para buscar y mostrar
            'posts' => fn() => Post::claimable()->with(['work', 'author'])->latest('publish_date')->get()
                ->map(fn(Post $p) => $this->target($p))->values(),
            'post'  => fn() => $post ? $this->target($post) : null,
            'media' => fn() => $post?->getMedia('gallery')->map(fn(Media $media) => [
                'id'              => $media->id,
                'name'            => $media->name,
                'collection_name' => $media->collection_name,
                'original_url'    => $media->original_url,
                'preview_url'     => $media->preview_url,
                'credit'          => $media->credit,
            ])->values() ?? [],
            // Con sesión: nombre propuesto y email fijo (el de la cuenta)
            'claimant' => $user ? ['name' => $user->name, 'email' => $user->email] : null,
            'limits' => [
                'nameMin'    => StoreClaim::NAME_MIN,
                'nameMax'    => StoreClaim::NAME_MAX,
                'messageMin' => StoreClaim::MESSAGE_MIN,
                'messageMax' => StoreClaim::MESSAGE_MAX,
                'proofsMax'  => StoreClaim::PROOFS_MAX,
                'urlMax'     => StoreClaim::URL_MAX,
            ],
        ]);
    }

    /**
     * Guarda la reclamación y, si hace falta, manda el email de verificación.
     * El envío va dentro de la transacción: si el email falla, no queda una claim imposible de verificar.
     */
    public function store(StoreClaim $request): RedirectResponse
    {
        $data = $request->validated();

        $claim = DB::transaction(function () use ($request, $data) {
            $claim = new Claim([
                'name'             => $data['name'],
                'email'            => $data['email'],
                'social_proof_url' => $data['proofs'],
                'message'          => $data['message'],
            ]);
            $claim->user_id = $request->user()?->id;
            $claim->save();

            $claim->posts()->attach($data['post_id']);
            $claim->media()->attach($data['media'] ?? []);

            if ($claim->status === ClaimStatus::PendingVerification) {
                Notification::route('mail', $claim->email)->notify(new ClaimVerificationNotification($claim));
            }

            return $claim;
        });

        return back()->with('success', $claim->status === ClaimStatus::PendingVerification
            ? __('entities.claims.sent_verify', ['email' => $claim->email])
            : __('entities.claims.sent'));
    }

    /** Enlace del email: confirma la reclamación y la pasa a revisión (un solo uso, 24 h) */
    public function verify(string $token): RedirectResponse
    {
        $claim = Claim::where('verification_token', $token)->first();

        if (! $claim?->verifyEmail()) {
            return redirect()->route('main')->with('error', __('entities.claims.verify_failed'));
        }

        return redirect()->route('main')->with('success', __('entities.claims.verified'));
    }

    /** Post tal como lo muestra el formulario (ClaimTarget) */
    private function target(Post $post): array
    {
        return [
            'id'           => $post->id,
            'title'        => $post->title,
            'article_type' => $post->article_type,
            'subject'      => $post->work?->title ?? $post->author?->display_name,
            'url'          => $post->showUrl(),
        ];
    }
}
