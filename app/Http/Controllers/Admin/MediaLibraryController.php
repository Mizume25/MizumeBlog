<?php

namespace App\Http\Controllers\Admin;

use App\Filters\MediaFilter;
use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Filters\MediaRequest;
use App\Http\Requests\Store\StoreMedia;
use App\Http\Requests\Update\UpdateMedia;
use App\Enums\MediaType;
use App\Enums\RevisionAction;
use App\Models\Author;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Services\MarkdownService;
use App\Services\PostGalleryService;
use App\Services\RevisionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class MediaLibraryController extends Controller
{
    use SharesConsentTerms;

    public function __construct(private RevisionService $revisions, private PostGalleryService $gallery) {}

    /**
     * Mediateca en JSON, para elegir una imagen sin salir de la página (editor de posts).
     * Mismos filtros y paginación que la pestaña del taller.
     */
    public function library(MediaRequest $request): JsonResponse
    {
        $query = (new MediaFilter($request->validated()))->apply(Media::query()->visibleTo($request->user())->latest('id'));

        return response()->json([
            'paginated' => $query->paginate(12),
            'works'     => Work::options(),
        ]);
    }

    /**
     * Vista de Formulario para crear una imagen
     */
    public function create()
    {
        $this->authorize('create', Media::class);

        // La mediateca es de la comunidad: mismas condiciones que las fichas
        return Inertia::render('panel/workshop/entities/media/create', $this->communityTermsProps());
    }

    /**
     * Sube una imagen a la mediateca, sin asociarla a nada: pasará a ser del primer post que la use
     * (Media::moveToGallery). Las portadas y fotos de autor se suben desde su ficha.
     */
    public function store(StoreMedia $request): RedirectResponse
    {
        $media = $this->upload($request->user(), MediaType::Library->value, $request->file('image'), $request->validated());

        return to_route('panel.workshop.media')
            ->with('success', __('entities.media.create', ['name' => $media->name, 'days' => Media::UNUSED_DAYS]));
    }

    /**
     * Vista de Formulario para editar una imagen
     */
    public function edit(Media $media)
    {
        $this->authorize('update', $media);

        return Inertia::render('panel/workshop/entities/media/edit', [
            'media' => [
                ...$media->only(['id', 'name', 'original_url', 'credit']),
                // (object): sin textos debe llegar {} y no []
                'alt' => (object) $media->getCustomProperty(Media::ALT, []),
                'moderated' => $media->moderated,
                // En una galería el nombre es la clave de ![alt](media:clave): no se cambia desde aquí
                'is_gallery' => $media->collection_name === MediaType::Gallery->value,
            ],
            ...$this->communityTermsProps(),
        ]);
    }

    /**
     * Editar una imagen (MediaPolicy::update). Un texto vacío se borra (el nombre no: es obligatorio);
     * sin archivo, se mantiene el actual.
     *
     * - Portada / foto de autor: sus datos dejan un ticket de la imagen; un archivo nuevo, el de su ficha.
     * - Galería (de un post) y sin usar: sin tickets. El archivo nuevo hereda la posición del anterior;
     *   en una galería toma además su propio nombre, y el contenido del post pasa a citarlo.
     */
    public function update(UpdateMedia $request, Media $media): RedirectResponse
    {
        $data = $request->validated();
        $file = $request->file('image');
        $name = $media->collection_name === MediaType::Gallery->value ? $media->name : ($data['name'] ?? $media->name);
        $data['name'] = $name;

        match (true) {
            $file !== null && $media->collection_name === MediaType::Gallery->value =>
                $name = DB::transaction(fn() => $this->gallery->replace($media, $file, $this->properties($data)))->name,

            ! $media->belongsToEntity() => DB::transaction(fn() => $file
                ? $this->replaceFile($media, $file, $data)
                : $this->fillDetails($media, $data)->save()),

            $file !== null => $this->revisions->record($media->model, RevisionAction::Update,
                fn(Work|Author $owner) => $this->upload($owner, $media->collection_name, $file, $data)),

            default => $this->revisions->record($media, RevisionAction::Update,
                fn(Media $media) => $this->fillDetails($media, $data)->save()),
        };

        $message = ['success', __('entities.media.edit', ['name' => $name])];

        // Con archivo nuevo, la imagen es otra: la página de edición de la anterior ya no existe
        return $file ? to_route('panel.workshop.media')->with(...$message) : back()->with(...$message);
    }

    private function upload(Work|Author|Post|User $owner, string $collection, UploadedFile $file, array $data): Media
    {
        $upload = $owner->addMedia($file)->withCustomProperties($this->properties($data));

        if (filled($data['name'] ?? null)) {
            $upload->usingName($data['name']);
        }

        return $upload->toMediaCollection($collection);
    }

    private function properties(array $data): array
    {
        return [
            ...Media::creditProperties($data['credit']['artist'] ?? null, $data['credit']['social'] ?? null),
            ...Media::altProperties($data['alt'] ?? null),
        ];
    }

    /** El recorte no se hereda: era de la imagen anterior */
    private function replaceFile(Media $media, UploadedFile $file, array $data): void
    {
        $new = $this->upload($media->model, $media->collection_name, $file, $data);
        $new->order_column = $media->order_column;
        $new->save();

        $media->delete();
    }

    private function fillDetails(Media $media, array $data): Media
    {
        $media->name = $data['name'];
        $media->setCredit($data['credit']['artist'] ?? null, $data['credit']['social'] ?? null);

        $alt = Media::altProperties($data['alt'] ?? null);

        return $alt === []
            ? $media->forgetCustomProperty(Media::ALT)
            : $media->setCustomProperty(Media::ALT, $alt[Media::ALT]);
    }

    /**
     * Borrar una imagen: el registro y sus archivos (original y conversiones). No hay papelera.
     *
     * - Portada / foto de autor: la ficha se queda sin imagen y queda un ticket con su copia.
     * - Galería de un post: además se quitan sus ![alt](media:clave) del markdown en todos los idiomas,
     *   igual que al quitarla desde el gestor de imágenes del post (PostGalleryService::sync).
     *
     * Las copias de esta imagen en galerías de posts son archivos propios: no se tocan.
     */
    public function destroy(Media $media, MarkdownService $markdown): RedirectResponse
    {
        $this->authorize('delete', $media);

        $name = $media->name;
        $post = $media->collection_name === MediaType::Gallery->value && $media->model instanceof Post
            ? $media->model
            : null;

        $media->belongsToEntity()
            ? $this->revisions->record($media, RevisionAction::Delete, fn(Media $media) => $media->delete())
            : $media->delete();

        if ($post) {
            $markdown->forgetImages($post, [Str::slug($name)]);
        }

        return back()->with('success', __('entities.media.delete', ['name' => $name]));
    }
}
