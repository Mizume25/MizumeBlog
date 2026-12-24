<?php

namespace App\Http\Requests\Update;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * Borrar la cuenta de otro desde la tabla de usuarios: se confirma escribiendo su correo.
 * Ruta solo para administradores (role:admin).
 */
class DeleteUser extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var User $target */
                $target = $this->route('user');

                if ($target->is($this->user()) || $target->isAdmin()) {
                    $validator->errors()->add('user', __('entities.users.delete_admin'));
                } elseif (Str::lower((string) $this->input('email')) !== Str::lower($target->email)) {
                    $validator->errors()->add('email', __('entities.users.delete_email'));
                }
            },
        ];
    }
}
