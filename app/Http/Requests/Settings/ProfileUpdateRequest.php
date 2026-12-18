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

            // Puede cambiarla, pero no dejarla vacía si ya la tiene
            'birth_date' => [
                'sometimes',
                'bail',
                $this->user()->birth_date ? 'required' : 'nullable',
                new BirthDate,
            ],
        ];
    }
}
