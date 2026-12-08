<?php

namespace App\Http\Requests\Update;

use App\Http\Requests\Concerns\ValidatesPostForm;
use App\Models\Post;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Editar un post desde el taller (panel.posts.update): datos, .md opcional y galería.
 * Quién: PostPolicy::update (su autor o un admin; legality solo admin).
 * Sin condiciones: se aceptaron al crearlo (posts.terms_accepted_at).
 */
class UpdatePost extends FormRequest
{
    use ValidatesPostForm;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->editingPost());
    }

    protected function editingPost(): ?Post
    {
        return $this->route('post');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->postRules();
    }
}
