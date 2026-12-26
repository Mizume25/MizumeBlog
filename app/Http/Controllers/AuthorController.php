<?php

namespace App\Http\Controllers;

use App\Enums\ArticleType;
use App\Enums\RevisionAction;
use App\Exceptions\AdultContentRestricted;
use App\Filters\AuthorFilter;
use App\Http\Controllers\Concerns\SavesPostContent;
use App\Http\Requests\Filters\AuthorFilterRequest;
use App\Http\Requests\Posts\PostContentRequest;
use App\Http\Requests\Posts\PostMediaRequest;
use App\Models\Author;
use App\Services\MarkdownService;
use App\Services\PostGalleryService;
use App\Services\RevisionService;
use App\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AuthorController extends Controller
{
    use SavesPostContent;

    public function __construct(
        private MarkdownService $markdown,
        private RevisionService $revisions,
    ) {}

    /**
     * Indice de Authores
     */
    public function index(AuthorFilterRequest $request)
    {

        $filters = $request->validated();

        $filter = new AuthorFilter($filters);


        // Sin los autores con alguna obra para adultos si no tiene edad: tampoco en el total ni en las páginas
        $paginated = $filter->apply(Author::query()->visibleTo($request->user()))->paginate(6)->withQueryString();

        $active = array_filter($filters, fn($v) => $v !== null && $v !== '');

        // now() en vez de flash() para que el mensaje no sobreviva a la siguiente petición
        if (!empty($active)) {
            session()->now('success', $this->message($active, $paginated->total()));
        }

        return Inertia::render('authors/index', [
            'paginated' => $paginated,
            'filters'   => (object) $filters,
        ]);
    }

    /**
     * Biografía de un autor. Los editores la ven también sin publicar y la escriben aquí mismo:
     * es de la comunidad, no de quien la creó (Post::canBeWrittenBy).
     */
    public function show(Request $request, Author $author)
    {
        $user = $request->user();

        // Con alguna obra para adultos, oculto con su biografía: página de no disponible
        AdultContentRestricted::unless($author->hasAdultWorks(), $user);

        $post = $author->article()->with('user:id,uuid,name')->first();

        if (! $post?->isVisibleTo($user)) {
            $name = $author->display_name;

            $msg = __('author.exceptions.withOutPost',['name' => $name]);

            return back()->with('error', $msg);
        }


        return Inertia::render('authors/show', [
            'author' => $author,
            'post' => $post,
            'build' => fn() => $this->markdown->build($post, ArticleType::Author),
            'locales' => fn() => $this->markdown->locales($post),
            // Contenido para el editor: solo lo reciben los editores
            'source' => fn() => $user && $post->canBeWrittenBy($user)
                ? $this->markdown->source($post, $this->editLocale($request))
                : null,
        ])->withViewData('meta', fn() => PageMeta::forAuthor($author));
    }

    /**
     * Guarda la biografía en un idioma (PostContentRequest: cualquier editor). El cambio se ve al momento
     * y pasa por revisión con la ficha del autor, igual que los de una obra.
     *
     * 409 si otro editor la ha cambiado desde que se cargó. Dentro de record(): así no queda ni ticket
     * ni ficha verificada por un guardado que no se ha hecho.
     */
    public function updateContent(PostContentRequest $request, Author $author): JsonResponse
    {
        $data = $request->validated();
        $post = $request->editedPost();
        $version = '';

        $this->revisions->record($author, RevisionAction::Update, function () use ($post, $data, &$version) {
            $version = $this->writePostContent($this->markdown, $post, $data);
        });

        return $this->contentSaved($post, $data['locale'], $version);
    }

    /** Sube una imagen a la galería de la biografía desde el editor (también pasa por revisión) */
    public function storeMedia(PostMediaRequest $request, Author $author, PostGalleryService $gallery): JsonResponse
    {
        $media = null;

        $this->revisions->record($author, RevisionAction::Update, function () use ($request, $gallery, &$media) {
            $media = $gallery->add($request->editedPost(), $request->file('image'), $request->validated());
        });

        return response()->json(['media' => $media->withoutRelations()], 201);
    }

    /** Versión que se edita (botones ES / EN). Sin ella, o si no es válida: la de la interfaz */
    private function editLocale(Request $request): ?string
    {
        $locale = $request->query('edit_locale');

        return in_array($locale, config('app.available_locales'), true) ? $locale : null;
    }

    private function message(array $filters, int $total): string
    {
        $parts = [];

        foreach ($filters as $k => $v) {
            $parts[] = __("filters.authors.messages.{$k}") . ": {$v}";
        }

        return trans_choice('filters.authors.applied', $total, [
            'filters' => implode(', ', $parts),
            'total'   => $total,
        ]);
    }
}
