<?php

namespace App\Http\Requests\Update;

use App\Enums\UserRole;
use App\Models\BannedUser;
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
        // Quitar el rol de editor o administrador exige decir por qué: lo lee él (correo y web)
        $revoking = $this->input('role') === UserRole::User->value && $this->route('user')->hasRoleAtLeast(UserRole::Editor);

        return [
            'role'           => ['required', Rule::enum(UserRole::class)],
            'featured_quota' => ['required', 'integer', 'between:0,255'],
            'reason'         => [$revoking ? 'required' : 'nullable', 'string', 'max:1000'],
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

                // Darle un rol ahora dejaría el borrado a medias (un administrador no se borra)
                if ($target->deletion_requested_at !== null) {
                    $validator->errors()->add('role', __('entities.users.being_deleted'));
                }

                // Un permanente está pendiente de perder el rol y su contenido: antes hay que levantarlo
                $role = UserRole::tryFrom((string) $this->input('role'));

                if ($role && $target->role !== $role && $role->atLeast($target->role)
                    && BannedUser::activeFor($target->email)?->isPermanent()) {
                    $validator->errors()->add('role', __('entities.users.banned_role'));
                }
            },
        ];
    }
}
