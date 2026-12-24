<?php

namespace App\Http\Requests\Comments;

use App\Models\Comment;
use App\Models\Post;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommentsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body'      => ['required', 'string', 'min:5', 'max:' . Comment::MAX_LENGTH],
            // Solo donde se puede leer: ni borradores ajenos ni posts de la papelera
            'post_id'   => ['bail', 'required', 'integer', function (string $attribute, mixed $value, Closure $fail) {
                $post = Post::find($value);

                // Uno oculto lo abre un administrador solo para revisarlo: no se comenta
                if (! $post?->isVisibleTo($this->user())
                    || ($post->hidden_at !== null && ! $post->canBeWrittenBy($this->user()))) {
                    $fail('validation.exists')->translate();
                }
            }],
            // La respuesta va en el mismo post que el comentario
            'parent_id' => ['sometimes', 'nullable', 'integer', Rule::exists('comments', 'id')->where('post_id', $this->integer('post_id'))],
        ];
    }
}
