<?php

namespace App\Http\Requests\Update;

use App\Models\Comment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Editar el texto de un comentario o respuesta: solo su autor (CommentPolicy).
 */
class UpdateComment extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('comment'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:5', 'max:' . Comment::MAX_LENGTH],
        ];
    }
}
