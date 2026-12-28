<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostType;
use App\Enums\RevisionAction;
use App\Filters\AuthorFilter;
use App\Filters\WorkFilters;
use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Filters\AuthorFilterRequest;
use App\Http\Requests\Filters\WorkFilterRequest;
use App\Http\Requests\Store\StorePolicy;
use App\Http\Requests\Store\StorePost;
use App\Http\Requests\Update\UpdatePost;
use App\Models\Author;
use App\Models\Media;
use App\Models\Post;
use App\Models\Series;
use App\Models\Tag;
use App\Models\Work;
use App\Services\MarkdownService;
use App\Services\PostGalleryService;
use App\Services\RevisionService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PostController extends Controller
{
    use SharesConsentTerms;

    public function __construct(
        private MarkdownService $markdown,
        private PostGalleryService $gallery,
        private RevisionService $revisions,
    ) {}

    /**
     * Crear post. Los selectores de obra y de autor (diálogos) reutilizan los filtros
     * de works.index y authors.index mediante partial reloads:
     * - Inertia::optional: no se consultan al cargar la página, solo cuando el diálogo
     *   las pide con only: ['works', 'workTags', 'workSeries'] o only: ['authors'].
     * - Cada diálogo envía solo sus filtros, así que `search` no se cruza entre ambos.
     */
    public function create(WorkFilterRequest $workRequest, AuthorFilterRequest $authorRequest)
    {
        $user = $workRequest->user();

        return Inertia::render('panel/workshop/entities/post/create', [
            'works' => Inertia::optional(fn() => (new WorkFilters($workRequest->filters()))
                ->apply(
                    Work::query()
                        ->visibleTo($user)
                        ->with('media', 'tags', 'authors')
                        ->whereDoesntHave('posts', fn($q) => $q->withTrashed()->where('user_id', $user->id))
                )
                ->paginate(6)
                ->withQueryString()),
            'workTags' => Inertia::optional(fn() => Tag::whereHas('works', fn($q) => $q->visibleTo($user))->alphabetical()->get()),
            'workSeries' => Inertia::optional(fn() => Series::filterOptions($user)),
            'authors' => Inertia::optional(fn() => (new AuthorFilter($authorRequest->validated()))
                ->apply(Author::query()->visibleTo($user)->whereDoesntHave('article', fn($q) => $q->withTrashed()))
                ->paginate(6)
                ->withQueryString()),

            ...$this->postTermsProps(),
        ]);
    }

    /**
     * Crea un artículo con su galería y su contenido.
     *
     * Orden: primero la galería (gestor de imágenes, en el orden recibido) y después el .md,
     * para que sus imágenes del ordenador (![x](foto.png)) encuentren las subidas en esta petición.
     * Sin .md se empieza de cero: se crea el archivo del idioma elegido con el título como sección.
     *
     * Nace como borrador (StorePost): se abre su edición para escribir el contenido y ponerle fecha.
     *
     * La biografía de un autor no es de quien la escribe: se asocia a un administrador (Post::communityOwner).
     */
    public function store(StorePost $request): RedirectResponse
    {
        $data = $request->validated();

        $author = isset($data['author_id']) ? Author::findOrFail($data['author_id']) : null;

        [$post, $notices] = $this->moderated($author, function () use ($request, $data, $author) {
            $post = $this->draft($data, PostType::Article)->fill([
                'work_id'   => $data['work_id'] ?? null,
                'author_id' => $data['author_id'] ?? null,
                'user_id'   => $author ? Post::communityOwner($request->user())->id : Auth::id(),
            ]);

            $post->forceFill([
                'code'              => $this->code($post->title),
                'terms_accepted_at' => now(),
            ])->save();

            return [$post, $this->fillNew($post, $request, $data)];
        });

        return to_route('panel.posts.edit', $post)->with(...$this->message('create_draft', $post, $notices));
    }

    /** Crear una política: el mismo formulario, sin obra ni autor (backoffice → Políticas) */
    public function createPolicy()
    {
        return Inertia::render('panel/backoffice/policies/create', ['minPublishLength' => Post::MIN_PUBLISH_LENGTH]);
    }

    /** Crea una política. Su code sale del título: es su dirección pública (/politicas/{code}) y no cambia al editarla. */
    public function storePolicy(StorePolicy $request): RedirectResponse
    {
        $data = $request->validated();

        [$post, $notices] = DB::transaction(function () use ($request, $data) {
            $post = $this->draft($data, PostType::Policy)->fill(['user_id' => Auth::id(), 'audience' => $data['audience']]);
            $post->forceFill(['code' => $this->policyCode($data['title'])])->save();

            return [$post, $this->fillNew($post, $request, $data)];
        });

        return to_route('panel.posts.edit', $post)->with(...$this->message('create', $post, $notices));
    }

    /** Post sin guardar con los datos comunes del formulario */
    private function draft(array $data, PostType $type): Post
    {
        return new Post([
            'title'        => array_filter($data['title']),
            'description'  => array_filter($data['description'] ?? []),
            'publish_date' => $data['publish_date'] ?? null,
            'type'         => $type,
        ]);
    }

    /** Galería y contenido de un post recién creado, en ese orden. Devuelve los avisos (message) */
    private function fillNew(Post $post, StorePost|StorePolicy $request, array $data): array
    {
        $synced = $this->gallery->sync($post, $data['images'] ?? []);

        $removed = $this->content($post, $request->contentLocale(), $request->file('content'), $synced['aliases']);

        $this->markdown->arrangeImages($post);

        return ['images_removed' => $removed, 'images_unused' => $this->gallery->releaseUnused($post, $synced['copies'])];
    }

    /**
     * Editar post: carga sus datos en PostForm.
     * - legality y políticas (contenido de la web): solo administradores.
     * - Biografía de un autor: cualquier editor.
     * - El resto: su autor o un administrador.
     */
    public function edit(Request $request, Post $post)
    {
        $user = $request->user();

        abort_unless($user->can('update', $post), 403);

        $post->load(['work.media', 'work.tags', 'work.authors', 'author']);
        $used = $this->markdown->usedImages($post)->pluck('id');

        return Inertia::render('panel/workshop/entities/post/edit', [
            'post' => [
                'id'           => $post->id,
                // Todas las traducciones: el formulario edita ambos idiomas
                'title'        => $post->getTranslations('title'),
                'description'  => $post->getTranslations('description'),
                'publish_date' => $post->publish_date,
                // Retirado por un administrador u oculto (PostHiddenReason), o null
                'hidden_reason' => $post->hidden_reason,
                'type'         => $post->type,
                'audience'     => $post->audience,
                // Botón azul "Ver": su autor lo abre también sin publicar (allí escribe el contenido)
                'show_url'     => $post->showUrl($user),
                'work_id'   => $post->work_id,
                'author_id' => $post->author_id,
                // Para pintar el tema actual sin abrir el diálogo (solo artículos)
                'work'      => $post->work,
                'author'    => $post->author,
                // Gestor de imágenes: la galería en su orden (order_column)
                'gallery'   => $post->getMedia('gallery')->map(fn(Media $media) => [
                    'id'           => $media->id,
                    'name'         => $media->name,
                    'file_name'    => $media->file_name,
                    'original_url' => $media->original_url,
                    'alt'          => (object) $media->getCustomProperty(Media::ALT, []),
                    'crop'         => $media->crop,
                    'used'         => $used->contains($media->id),
                ])->values(),
                // Idiomas con contenido y longitud del más completo (aviso para publicar)
                'locales'        => $this->markdown->locales($post),
                'content_length' => $this->markdown->contentLength($post),
            ],
            'minPublishLength' => Post::MIN_PUBLISH_LENGTH,
        ]);
    }

    /**
     * Guarda los datos del post y, si llegan, su galería (sync_gallery) y su .md.
     * El .md sustituye solo al idioma content_locale: el otro idioma no se toca.
     */
    public function update(UpdatePost $request, Post $post): RedirectResponse
    {
        $data = $request->validated();

        $notices = $this->moderated($post->author, function () use ($request, $data, $post) {
            // replace: un idioma que se vacía en el formulario deja de existir (setTranslations lo conservaría)
            $post->replaceTranslations('title', array_filter($data['title']));
            $post->replaceTranslations('description', array_filter($data['description'] ?? []));
            $post->publish_date = $data['publish_date'] ?? null;

            if ($post->type === PostType::Article) {
                $post->work_id = $data['work_id'] ?? null;
                $post->author_id = $data['author_id'] ?? null;
            }

            if ($post->type === PostType::Policy) {
                $post->audience = $data['audience'];
            }

            $post->save();

            $sync = $request->boolean('sync_gallery');

            $synced = $sync
                ? $this->gallery->sync($post, $data['images'] ?? [], $data['gallery_known'] ?? [])
                : ['aliases' => [], 'copies' => []];

            $removed = $this->content($post, $request->contentLocale(), $request->file('content'), $synced['aliases']);

            // Con el gestor enviado, el orden de las imágenes del .md es el de la galería
            if ($sync) {
                $this->markdown->arrangeImages($post);
            }

            return ['images_removed' => $removed, 'images_unused' => $this->gallery->releaseUnused($post, $synced['copies'])];
        });

        return back()->with(...$this->message('edit', $post, $notices));
    }

    /** A la papelera: conserva contenido, imágenes y comentarios para poder restaurarlo */
    public function destroy(Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);

        $post->delete();

        $key = $post->type === PostType::Policy ? 'delete_policy' : 'delete';

        return back()->with('success', __("entities.posts.{$key}", ['title' => $post->title]));
    }

    /** Vuelve como estaba: publicado, programado o borrador, según su fecha */
    public function restore(Post $post): RedirectResponse
    {
        $this->authorize('restore', $post);

        // Su obra o su autor pudo borrarse mientras el post estaba en la papelera
        if (($post->work_id && ! $post->work) || ($post->author_id && ! $post->author)) {
            return back()->with('error', __('entities.posts.restore_orphan', ['title' => $post->title]));
        }

        $post->restore();

        return back()->with('success', __('entities.posts.restore', ['title' => $post->title]));
    }

    /**
     * Ejecuta $save en una transacción. Si el post es la biografía de un autor, a través de RevisionService:
     * el cambio queda en un ticket de ese autor y su ficha, «sin moderar» si no lo hace un administrador.
     *
     * @template T
     * @param Closure(): T $save
     * @return T
     */
    private function moderated(?Author $author, Closure $save): mixed
    {
        if ($author === null) {
            return DB::transaction($save);
        }

        $result = null;

        $this->revisions->record($author, RevisionAction::Update, function () use ($save, &$result) {
            $result = $save();
        });

        return $result;
    }

    /**
     * Escribe el .md subido o, si el post aún no tiene contenido, el de partida.
     *
     * @param array<string, string> $aliases Nombres anteriores de las imágenes (PostGalleryService::sync)
     * @return int Imágenes del .md quitadas por no existir (ver MarkdownService::import)
     */
    private function content(Post $post, string $locale, ?UploadedFile $file, array $aliases = []): int
    {
        if ($file) {
            // Sin BOM: el primer ## no se reconocería como sección
            return $this->markdown->import($post, $locale, preg_replace('/^\xEF\xBB\xBF/', '', $file->get()), $aliases);
        }

        if ($this->markdown->isEmpty($post)) {
            $this->markdown->import($post, $locale, '## ' . $post->getTranslation('title', $locale) . "\n\n");
        }

        return 0;
    }

    /** Carpeta del contenido: AB-x7Kq (2 letras del título + aleatorio), única en posts.code */
    private function code(string $title): string
    {
        $prefix = strtoupper(Str::substr(Str::slug($title, ''), 0, 2)) ?: 'PO';

        do {
            $code = $prefix . '-' . Str::random(6);
        } while (Post::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    /** Dirección de una política: su título como slug, sin repetir (tampoco con las de la papelera) */
    private function policyCode(array $title): string
    {
        $base = Str::slug(Str::limit($title['es'] ?? $title['en'], 200, '')) ?: 'politica';

        for ($code = $base, $i = 2; Post::withTrashed()->where('code', $code)->exists(); $i++) {
            $code = "{$base}-{$i}";
        }

        return $code;
    }

    /**
     * Flash del resultado: success, o warning si se quitaron imágenes del .md o hay subidas que no aparecen en él.
     *
     * @param array{images_removed: int, images_unused: int} $notices
     * @return array{0: string, 1: string}
     */
    private function message(string $action, Post $post, array $notices): array
    {
        $text = __("entities.posts.{$action}", ['title' => $post->title]);

        $notices = array_filter($notices);

        foreach ($notices as $key => $count) {
            $text .= ' ' . trans_choice("entities.posts.{$key}", $count, ['count' => $count, 'days' => Media::UNUSED_DAYS]);
        }

        return [$notices === [] ? 'success' : 'warning', $text];
    }
}
