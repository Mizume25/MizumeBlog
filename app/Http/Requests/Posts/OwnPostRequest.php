<?php

namespace App\Http\Requests\Posts;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base de las peticiones que modifican un post: /works/{work}/posts/{post}/…
 */
abstract class OwnPostRequest extends FormRequest
{
    /**
     * Solo el autor del post (ni siquiera un admin), y el post debe ser de la obra de la URL.
     */
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $post->work_id === $this->route('work')->id
            && $post->isOwnedBy($this->user());
    }
}
