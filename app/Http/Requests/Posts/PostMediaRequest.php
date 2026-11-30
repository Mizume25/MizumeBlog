<?php

namespace App\Http\Requests\Posts;

use App\Models\Media;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Subir una imagen a la galería de un post. Límites = MediaCreateSchema (frontend).
 */
class PostMediaRequest extends OwnPostRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // mimes mira el contenido; extensions, el nombre: un .html con contenido de imagen no pasa
            'image'  => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
            'name'   => ['nullable', 'string', 'max:255'],
            'alt'    => ['nullable', 'array:es,en'],
            'alt.es' => ['nullable', 'string', 'max:255'],
            'alt.en' => ['nullable', 'string', 'max:255'],
            ...Media::creditRules(),
        ];
    }
}
