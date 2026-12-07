<?php

namespace App\Http\Requests\Store;

use App\Enums\ConsentContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear un término de las condiciones (consent_terms). Solo administradores (role:admin en las rutas).
 * Límites iguales que ConsentTermSchema (types/schemas.ts).
 */
class StoreConsentTerm extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'context'  => ['required', Rule::enum(ConsentContext::class)],
            // Traducible: obligatorio en al menos un idioma (zTranslatable)
            'body'     => ['required', 'array:es,en'],
            'body.es'  => ['nullable', 'required_without:body.en', 'string', 'min:10', 'max:2000'],
            'body.en'  => ['nullable', 'required_without:body.es', 'string', 'min:10', 'max:2000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'active'   => ['required', 'boolean'],
        ];
    }

    /** Sin posición se coloca la primera (0), igual que el default de la columna */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);

        if ($key === null) {
            $data['position'] ??= 0;
        }

        return $data;
    }
}
