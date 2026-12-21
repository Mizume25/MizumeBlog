<?php

namespace App\Http\Requests\Update;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Imágenes de varias fichas a la vez (después de un CSV): portadas de obras y fotos de autores.
 * covers[{id de la obra}] y profiles[{id del autor}]. Los permisos se miran ficha a ficha en el controlador.
 * Mismos límites que la portada y la foto de sus formularios.
 */
class UpdateEntityImages extends FormRequest
{
    public const int MAX_FILES = 50;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $image = ['file', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'safe_image'];

        return [
            'covers'     => ['nullable', 'array', 'max:' . self::MAX_FILES],
            'covers.*'   => $image,
            'profiles'   => ['nullable', 'array', 'max:' . self::MAX_FILES],
            'profiles.*' => $image,
        ];
    }

    public function attributes(): array
    {
        return [
            'covers.*'   => __('entities.works.fields.cover'),
            'profiles.*' => __('entities.authors.fields.profile'),
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                if (count($this->file('covers', [])) + count($this->file('profiles', [])) === 0) {
                    $validator->errors()->add('images', __('entities.images.none'));
                }
            },
        ];
    }
}
