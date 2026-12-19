<?php

namespace App\Http\Requests\Update;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Rol y cupo de destacados de un usuario. Ruta solo para administradores (role:admin).
 * Un administrador no puede cambiar su propio rol (podría quedarse la web sin administradores).
 */
class UpdateUser extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ruta solo para administradores (role:admin)
    }

    public function rules(): array
    {
        return [
            'role'           => ['required', Rule::enum(UserRole::class)],
            'featured_quota' => ['required', 'integer', 'between:0,255'],
            'unban'          => ['sometimes', 'boolean'],   // levanta el baneo y caduca las faltas
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var User $target */
                $target = $this->route('user');

                if ($target->is($this->user()) && $this->input('role') !== $target->role?->value) {
                    $validator->errors()->add('role', __('entities.users.own_role'));
                }
            },
        ];
    }
}
