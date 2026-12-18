<?php

namespace App\Http\Requests\Update;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Ids de los posts que el editor deja destacados. Lista vacía = ninguno.
 * El límite lo comprueba FeaturedPostService, con el usuario bloqueado.
 */
class UpdateFeaturedPosts extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ruta solo para editores (role:editor); cada post se comprueba en after()
    }

    public function rules(): array
    {
        return [
            'posts'   => ['present', 'array', 'max:255'],
            'posts.*' => ['integer', 'distinct'],
        ];
    }

    /** Solo posts propios que se pueden destacar: uno solo que no valga anula todo el cambio */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $ids = $this->input('posts');

                if (Post::query()->featurableBy($this->user())->whereKey($ids)->count() !== count($ids)) {
                    $validator->errors()->add('posts', __('entities.featured.invalid'));
                }
            },
        ];
    }
}
