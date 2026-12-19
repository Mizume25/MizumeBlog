<?php

namespace App\Http\Requests\Store;

use App\Models\EditorRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Pedir ser editor (ruta con auth y verified) */
class StoreEditorRequest extends FormRequest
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
            'message' => ['required', 'string', 'min:' . EditorRequest::MESSAGE_MIN, 'max:' . EditorRequest::MESSAGE_MAX],
        ];
    }

    /** Lo mismo que enseña la página: ya es editor, tiene una pendiente, debe esperar o tiene faltas */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $state = EditorRequest::stateFor($this->user())['state'];

                if ($state !== 'open') {
                    $validator->errors()->add('message', __("entities.editor_requests.closed.{$state}"));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['message' => __('entities.editor_requests.message')];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['message' => trim((string) $this->message)]);
    }
}
