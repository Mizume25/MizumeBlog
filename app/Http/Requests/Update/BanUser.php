<?php

namespace App\Http\Requests\Update;

use App\Models\BannedUser;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Banear desde la tabla de usuarios. Ruta solo para administradores (role:admin).
 * days: 7, 30 o null (permanente); la clave debe llegar siempre, para no banear para siempre por omisión.
 */
class BanUser extends FormRequest
{
    public const REASON_MAX = 1000;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:' . self::REASON_MAX],
            'days'   => ['present', 'nullable', 'integer', Rule::in([7, 30])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var User $target */
                $target = $this->route('user');

                $error = match (true) {
                    $target->is($this->user()) => 'ban_self',
                    $target->isAdmin()         => 'ban_admin',
                    (bool) BannedUser::activeFor($target->email)?->isPermanent() => 'already_banned',
                    default => null,
                };

                if ($error) {
                    $validator->errors()->add('user', __("entities.users.{$error}"));
                }
            },
        ];
    }
}
