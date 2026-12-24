<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

/** Dejar de ser editor. Un administrador no: antes otro tiene que cambiarle el rol */
class EditorRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isEditor();
    }

    public function rules(): array
    {
        return [
            'keeps_posts' => ['required', 'boolean'],
        ];
    }
}
