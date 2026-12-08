<?php

namespace App\Http\Requests\Store;

use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\ValidatesPostForm;
use App\Models\Post;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Crear un artículo desde el taller (panel.posts.store). Reglas en ValidatesPostForm.
 * Las condiciones de post_create se piden en cada post (ValidatesConsentTerms).
 */
class StorePost extends FormRequest
{
    use ValidatesConsentTerms;
    use ValidatesPostForm;

    public function authorize(): bool
    {
        return $this->user()->can('create', Post::class);
    }

    protected function editingPost(): ?Post
    {
        return null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [...$this->postRules(), ...$this->postTermsRules()];
    }
}
