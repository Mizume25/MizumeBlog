<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use App\Rules\BirthDate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],

            // Con el correo se recupera la contraseña: cambiarlo con una sesión ajena sería quedarse la cuenta
            'current_password' => $this->changesEmail() ? ['required', 'current_password'] : ['exclude'],
            // Puede cambiarla, pero no dejarla vacía si ya la tiene
            'birth_date' => [
                'sometimes',
                'bail',
                $this->user()->birth_date ? 'required' : 'nullable',
                new BirthDate,
            ],
            // «Conservar mis publicaciones»: solo para quien es o ha sido editor
            'keeps_posts' => $this->user()->keeps_posts === null ? ['exclude'] : ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'current_password.required' => __('auth.email_needs_password'),
            // Quien se registró con Google tiene una contraseña aleatoria que no conoce
            'current_password.current_password' => __($this->user()->google_id ? 'auth.password_google' : 'auth.password'),
        ];
    }

    private function changesEmail(): bool
    {
        return $this->input('email') !== $this->user()->email;
    }
}
