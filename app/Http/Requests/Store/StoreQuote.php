<?php

namespace App\Http\Requests\Store;

use App\Models\Quote;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Nueva cita (backoffice). Texto libre: obra y autor se escriben a mano.
 * quote es traducible: basta con un idioma (el otro, vacío, no se envía).
 * Lo reutiliza UpdateQuote: editar pide exactamente lo mismo.
 */
class StoreQuote extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ruta solo para administradores (role:admin)
    }

    public function rules(): array
    {
        $text = ['nullable', 'string', 'min:' . Quote::QUOTE_MIN, 'max:' . Quote::QUOTE_MAX];
        $source = ['required', 'string', 'min:' . Quote::SOURCE_MIN, 'max:' . Quote::SOURCE_MAX];

        return [
            'quote'         => ['required', 'array:es,en'],
            'quote.es'      => [...$text, 'required_without:quote.en'],
            'quote.en'      => [...$text, 'required_without:quote.es'],
            'source_title'  => $source,
            'source_author' => $source,
        ];
    }

    /** Sin espacios sobrantes: así no hay variantes del mismo autor u obra ("Murakami " / "Murakami") */
    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => is_string($v) ? preg_replace('/\s+/u', ' ', trim($v)) : $v;

        $this->merge([
            'source_title'  => $clean($this->input('source_title')),
            'source_author' => $clean($this->input('source_author')),
            'quote'         => is_array($this->input('quote'))
                ? array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : $v, $this->input('quote')), fn ($v) => filled($v))
                : $this->input('quote'),
        ]);
    }

    /** Solo los idiomas con texto: un idioma vacío no se guarda como traducción */
    public function quoteData(): array
    {
        $data = $this->validated();
        $data['quote'] = array_filter($data['quote'], fn ($v) => filled($v));

        return $data;
    }
}
