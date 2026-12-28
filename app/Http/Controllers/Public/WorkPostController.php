<?php

namespace App\Http\Controllers\Public;

use App\Enums\ArticleType;
use App\Exceptions\AdultContentRestricted;
use App\Http\Controllers\Concerns\SavesPostContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Posts\PostContentRequest;
use App\Http\Requests\Posts\PostMediaRequest;
use App\Http\Requests\Store\StoreReport;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Services\MarkdownService;
use App\Services\PostGalleryService;
use App\Services\PostPdfService;
use App\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Páginas de un post dentro del contexto de un work.
 *
 * Todas comparten el layout persistente WorkShowLayout (card del work, pestañas, aside),
 * por eso todas reciben `work` y `post`. Cada página añade solo los datos de SU entidad:
 * posts → maquetación del markdown · comments → hilo de comentarios · reports → formulario de reportes
 */
class WorkPostController extends Controller
{
    use SavesPostContent;

    public function __construct(private MarkdownService $markdown) {}

    /**
     * Pestaña de publicación: contenido maquetado del post
     */
    public function show(Request $request, Work $work, Post $post): Response
    {
        // Versión que edita el autor (botones ES / EN del editor). Sin ella, o si no es válida: la de la interfaz
        $editLocale = in_array($request->query('edit_locale'), config('app.available_locales'), true)
            ? $request->query('edit_locale')
            : null;

        return Inertia::render('works/show/post', [
            ...$this->context($work, $post),
            'build' => fn() => $this->markdown->build($post, ArticleType::Work),
            // Etiquetas ES / EN de la cabecera (se recarga al guardar: puede nacer una versión nueva)
            'locales' => fn() => $this->markdown->locales($post),
            // Contenido para el editor: solo lo recibe quien puede escribirlo (su autor, mientras sea editor)
            'source' => fn() => Auth::check() && $post->canBeWrittenBy(Auth::user())
                ? $this->markdown->source($post, $editLocale)
                : null,
        ])->withViewData('meta', fn() => PageMeta::forPost($post, $work));
    }

    /**
     * Guarda el contenido del post (solo su autor: PostContentRequest).
     *
     * Responde JSON para poder seguir escribiendo mientras se guarda.
     * 409 si el archivo ha cambiado desde que se cargó (p. ej. en otra pestaña). Ver SavesPostContent.
     */
    public function updateContent(PostContentRequest $request, Work $work, Post $post): JsonResponse
    {
        $data = $request->validated();

        return $this->contentSaved($post, $data['locale'], $this->writePostContent($this->markdown, $post, $data));
    }

    /**
     * Pestaña de comentarios: entidad independiente, se recarga sola con `only: ['comments']`
     * Los invitados no reciben comentarios (la vista les pide registrarse)
     */
    public function comments(Work $work, Post $post): Response
    {
        return Inertia::render('works/show/comments', [
            ...$this->context($work, $post),
            'comments' => fn() => Auth::check() ? Comment::threadOf($post->id)->get() : [],
        ]);
    }

    /**
     * Pestaña de reportes: formulario para avisar de que el post incumple las normas.
     * `reportForm.state` dice qué pintar: guest / unverified / own / reported (ya tiene uno abierto) / open.
     */
    public function reports(Request $request, Work $work, Post $post): Response
    {
        return Inertia::render('works/show/reports', [
            ...$this->context($work, $post),
            'reportForm' => fn() => $this->reportForm($request->user(), $post),
        ]);
    }

    /**
     * Sube una imagen a la galería del post (solo su autor: PostMediaRequest).
     *
     * Responde JSON y no una visita de Inertia: recargar las props descartaría lo escrito en el editor.
     */
    public function storeMedia(PostMediaRequest $request, Work $work, Post $post, PostGalleryService $gallery): JsonResponse
    {
        $media = $gallery->add($post, $request->file('image'), $request->validated());

        // withoutRelations: Spatie deja cargado el post y saldría entero en el JSON
        return response()->json(['media' => $media->withoutRelations()], 201);
    }

    /** Estado y datos del formulario de reportes del post */
    private function reportForm(?User $user, Post $post): array
    {
        $state = match (true) {
            $user === null                => 'guest',
            ! $user->hasVerifiedEmail()   => 'unverified',
            $post->isOwnedBy($user)       => 'own',
            $post->reports()->pending()->where('reports.user_id', $user->id)->exists() => 'reported',
            default                       => 'open',
        };

        return [
            'state'  => $state,
            // Solo las que se ven en el post, y solo si se va a pintar el formulario
            'media'  => $state === 'open'
                ? app(MarkdownService::class)->usedImages($post)->map(fn(Media $media) => [
                    'id'              => $media->id,
                    'name'            => $media->name,
                    'collection_name' => $media->collection_name,
                    'original_url'    => $media->original_url,
                    'preview_url'     => $media->preview_url,
                    'credit'          => $media->credit,
                ])->values()
                : [],
            'limits' => [
                'messageMin' => StoreReport::MESSAGE_MIN,
                'messageMax' => StoreReport::MESSAGE_MAX,
            ],
        ];
    }

    /**
     * Props que necesita el layout: el work y el post abierto.
     * El post debe pertenecer al work y estar publicado. Su autor lo ve también sin publicar:
     * un post creado sin .md (o con poco contenido) solo puede escribirse aquí, en el editor.
     */
    private function context(Work $work, Post $post): array
    {
        // Antes que el 404: el enlace a un post de una obra para adultos lleva a la página de no disponible
        AdultContentRestricted::unless($work->is_adult, Auth::user());

        abort_unless($post->work_id === $work->id && $post->isVisibleTo(Auth::user()), 404);

        $work->load('authors');
        $post->load('user:id,uuid,name');

        return [
            'work' => $work,
            'post' => $post,
        ];
    }

    /**
     * Exportación PDF. Mismo criterio que context(): publicado o, si no, solo su autor.
     */
    public function pdf(Request $request, string $id, PostPdfService $pdf)
    {
        $post = Post::findOrFail($id);

        AdultContentRestricted::unless($post->isAdult(), $request->user());

        abort_unless($post->isVisibleTo($request->user()), 404);

        return $pdf->make($post, app()->getLocale())->download(str_replace(['/', '\\'], '-', $post->title) . '.pdf');
    }
}
