<?php

namespace App\Http\Requests\Posts;

use App\Models\Media;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Subir una imagen a la galería de un post. Límites = MediaCreateSchema (frontend).
 */
class PostMediaRequest extends OwnPostRequest
{
    public const MAX_KILOBYTES = 5120;

    /** mimes mira el contenido; extensions, el nombre: un .html con contenido de imagen no pasa */
    public const IMAGE_RULES = ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:' . self::MAX_KILOBYTES, 'safe_image'];

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image'  => self::IMAGE_RULES,
            'name'   => ['nullable', 'string', 'max:255'],
            'alt'    => ['nullable', 'array:es,en'],
            'alt.es' => ['nullable', 'string', 'max:255'],
            'alt.en' => ['nullable', 'string', 'max:255'],
            ...Media::creditRules(),
        ];
    }
}
