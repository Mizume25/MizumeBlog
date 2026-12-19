<?php

namespace App\Http\Requests\Update;

use App\Models\EditorRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** Aceptar o rechazar una solicitud de editor: la respuesta es obligatoria al rechazar. Solo administradores (rutas). */
class ResolveEditorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'accept' => ['required', 'boolean'],
            'reply'  => [$this->boolean('accept') ? 'nullable' : 'required', 'string', 'max:' . EditorRequest::REPLY_MAX],
        ];
    }

    public function attributes(): array
    {
        return ['reply' => __('entities.editor_requests.reply')];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['reply' => filled($this->reply) ? trim((string) $this->reply) : null]);
    }
}
