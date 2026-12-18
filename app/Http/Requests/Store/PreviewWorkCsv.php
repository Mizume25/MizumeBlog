<?php

namespace App\Http\Requests\Store;

use App\Models\Work;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** Paso 1 del CSV de obras: solo el archivo. Leerlo no escribe nada (CsvWorkImportService::preview) */
class PreviewWorkCsv extends FormRequest
{
    public const int MAX_KB = 1024;

    public function authorize(): bool
    {
        return $this->user()->can('create', Work::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // txt: muchos navegadores mandan el CSV como text/plain
        return ['file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv', 'max:' . self::MAX_KB]];
    }

    public function attributes(): array
    {
        return ['file' => __('entities.csv.file')];
    }
}
