<?php

namespace App\Http\Requests\Store;

use App\Http\Requests\Concerns\ValidatesPostForm;
use App\Models\Post;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Crear una política desde el backoffice (panel.backoffice.policies.store).
 * Las reglas de un post, sin obra ni autor y sin las condiciones de post_create: es contenido de la web.
 */
class StorePolicy extends FormRequest
{
    use ValidatesPostForm;

    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function editingPost(): ?Post
    {
        return null;
    }

    protected function isArticle(): bool
    {
        return false;
    }

    protected function isPolicy(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->postRules();
    }
}
