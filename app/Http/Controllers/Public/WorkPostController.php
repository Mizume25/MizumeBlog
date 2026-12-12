<?php

namespace App\Http\Controllers\Public;

use App\Enums\ArticleType;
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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use App\Services\Markdown\PdfAnchorExtension;
use App\Services\Markdown\PdfImageExtension;
use App\Services\Markdown\PostLayoutExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Páginas de un post dentro del contexto de un work.
 *
 * Todas comparten el layout persistente WorkShowLayout (card del work, pestañas, aside),
 * por eso todas reciben `work` y `post`. Cada página añade solo los datos de SU entidad:
 * posts → maquetación del markdown · comments → hilo de comentarios · reports → formulario de reportes
 */
class WorkPostController extends Controller
{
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
            // Contenido para el editor: solo lo recibe el autor del post
            'source' => fn() => Auth::check() && $post->isOwnedBy(Auth::user())
                ? $this->markdown->source($post, $editLocale)
                : null,
        ]);
    }

    /**
     * Guarda el contenido del post (solo su autor: PostContentRequest).
     *
     * Responde JSON para poder seguir escribiendo mientras se guarda.
     * 409 si el archivo ha cambiado desde que se cargó (p. ej. en otra pestaña).
     */
    public function updateContent(PostContentRequest $request, Work $work, Post $post): JsonResponse
    {
        $data = $request->validated();

        $version = $this->markdown->save($post, $data['locale'], $data['content'], $data['version']);

        abort_if($version === null, 409);

        // "Última edición" del taller: el contenido está en disco, no en la fila del post
        $post->touch();

        // Mensaje en el idioma de la interfaz (cookie lang); la versión guardada puede ser otra
        return response()->json([
            'version' => $version,
            'message' => __('entities.posts.content', [
                'title'    => $post->title,
                'language' => __("entities.posts.languages.{$data['locale']}"),
            ]),
        ]);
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
    public function storeMedia(PostMediaRequest $request, Work $work, Post $post): JsonResponse
    {
        $data = $request->validated();
        $file = $request->file('image');

        $name = $data['name'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        $media = $post->addMedia($file)
            ->usingName($post->uniqueMediaKey($name))
            ->withCustomProperties([
                ...Media::creditProperties($data['credit']['artist'] ?? null, $data['credit']['social'] ?? null),
                ...Media::altProperties($data['alt'] ?? null),
            ])
            ->toMediaCollection('gallery');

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
            // La galería solo hace falta si se va a pintar el formulario
            'media'  => $state === 'open'
                ? $post->getMedia('gallery')->map(fn(Media $media) => [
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
        abort_unless($post->work_id === $work->id && $post->isVisibleTo(Auth::user()), 404);

        $work->load('authors');
        $post->load('user:id,uuid,name');

        return [
            'work' => $work,
            'post' => $post,
        ];
    }

    /**
     * Exportacion PDF
     */
    public function pdf(string $id)
    {
        $post = Post::findOrFail($id);

        $files = $this->markdown->build($post);   // work o author: se deduce del post

        // El contenido lo escriben los usuarios y dompdf puede leer archivos del proyecto:
        // se quita el HTML y se bloquean los enlaces e imágenes con file:, data:, javascript:...
        $env = new Environment(['html_input' => 'strip', 'allow_unsafe_links' => false]);

        $env->addExtension(new CommonMarkCoreExtension());

        $env->addExtension(new TableExtension());

        // Alineación de párrafos y tamaño de imágenes
        $env->addExtension(new PostLayoutExtension());

        // Después de la maquetación: una imagen externa pasa a enlace, y el tamaño ya se ha leído
        $env->addExtension(new PdfImageExtension($post));

        // Destino de los enlaces del índice
        $env->addExtension(new PdfAnchorExtension($files['index']));



        $converter = new MarkdownConverter($env);

        $html = $converter->convert($files["content"])->getContent();



        $pdf = Pdf::loadView('post.pdf', [
            'content' => $html,
            'post' => $post,
            'index' => $files["index"]
        ]);

        return $pdf->download("{$post->title}.pdf");
    }
}
