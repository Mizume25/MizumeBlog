<?php

namespace App\Http\Requests\Posts;

use App\Enums\PostType;
use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base de las peticiones que modifican el contenido de un post:
 * - /works/{work}/posts/{post}/… → solo su autor (ni siquiera un admin), y el post debe ser de esa obra.
 * - /authors/{author}/…          → la biografía del autor: cualquier editor (Post::canBeWrittenBy).
 * - /site-pages/{post}/…         → textos legales y community: cualquier administrador.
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
        $work = $this->route('work');

        if ($work === null) {
            return in_array($post->type, PostType::sitePages(), true) ? $post : null;
        }

        return $post->work_id === $work->id ? $post : null;
    }
}
