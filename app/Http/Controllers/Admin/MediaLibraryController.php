<?php

namespace App\Http\Controllers\Admin;

use App\Filters\MediaFilter;
use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Filters\MediaRequest;
use App\Models\Media;
use App\Models\Work;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;

class MediaLibraryController extends Controller
{
    use SharesConsentTerms;

    /**
     * Mediateca en JSON, para elegir una imagen sin salir de la página (editor de posts).
     * Mismos filtros y paginación que la pestaña del taller.
     */
    public function library(MediaRequest $request): JsonResponse
    {
        $query = (new MediaFilter($request->validated()))->apply(Media::query()->latest('id'));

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
        // La mediateca es de la comunidad: mismas condiciones que las fichas
        return Inertia::render('panel/workshop/entities/media/create', $this->communityTermsProps());
    }

    /**
     * Crear una imagen (pendiente de implementar).
     *
     * Falta decidir a qué modelo pertenece: media.model_type / model_id son obligatorios.
     *
     * 501 y no un método vacío: Inertia tomaría la respuesta vacía como un éxito
     * y el formulario se limpiaría sin haber guardado nada.
     */
    public function store()
    {
        abort(501);
    }

    /**
     * Vista de Formulario para editar una imagen
     */
    public function edit(Media $media)
    {
        return Inertia::render('panel/workshop/entities/media/edit', [
            'media' => [
                ...$media->only(['id', 'name', 'original_url', 'credit']),
                // (object): sin textos debe llegar {} y no []
                'alt' => (object) $media->getCustomProperty(Media::ALT, []),
            ],
            ...$this->communityTermsProps(),
        ]);
    }

    /**
     * Editar una imagen (pendiente de implementar).
     *
     * Falta decidir quién puede editarla: las portadas y las fotos de autor son parte de una ficha
     * de la comunidad (sus cambios se proponen); las galerías son del autor del post.
     *
     * Al implementarlo: null en un texto = borrarlo; null en image = mantener la imagen actual.
     */
    public function update(Media $media)
    {
        abort(501);
    }
}
