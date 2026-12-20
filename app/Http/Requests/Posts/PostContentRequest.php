<?php

namespace App\Http\Requests\Posts;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Guardar el contenido (Markdown) de un post en un idioma.
 */
class PostContentRequest extends OwnPostRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Sin max: los posts no tienen límite de extensión (solo el de la petición, post_max_size)
            'content' => ['required', 'string'],
            // El idioma que se estaba editando, no el de la petición: puede cambiar mientras se guarda
            'locale'  => ['required', Rule::in(config('app.available_locales'))],
            // Versión que se cargó en el editor (MarkdownService::source)
            'version' => ['required', 'string', 'max:64'],
            // El texto es mucho más corto que el guardado y se ha confirmado (SavesPostContent)
            'confirm_short' => ['sometimes', 'boolean'],
        ];
    }
}
