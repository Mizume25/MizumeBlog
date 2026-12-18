<?php

namespace App\Http\Requests\Posts;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base de las peticiones que modifican el contenido de un post:
 * - /works/{work}/posts/{post}/… → solo su autor (ni siquiera un admin), y el post debe ser de esa obra.
 * - /authors/{author}/…          → la biografía del autor: cualquier editor (Post::canBeWrittenBy).
 */
abstract class OwnPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $post = $this->editedPost();

        return $post !== null && $post->canBeWrittenBy($this->user());
    }

    /** El post que se modifica, o null si el autor no tiene biografía o el post es de otra obra */
    public function editedPost(): ?Post
    {
        if ($author = $this->route('author')) {
            return $author->article;
        }

        $post = $this->route('post');

        return $post->work_id === $this->route('work')->id ? $post : null;
    }
}
