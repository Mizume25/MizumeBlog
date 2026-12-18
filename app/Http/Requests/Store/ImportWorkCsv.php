<?php

namespace App\Http\Requests\Store;

use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\WarnsAboutDuplicates;
use App\Models\Work;
use App\Services\CsvWorkImportService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * Paso 2 del CSV de obras: el token de la vista previa. Se crea lo que se confirmó, no un archivo nuevo.
 * Si alguna fila se parece a una obra que ya existe, hay que confirmarlo (confirm_duplicate), como en el formulario.
 */
class ImportWorkCsv extends FormRequest
{
    use ValidatesConsentTerms;
    use WarnsAboutDuplicates;

    private ?array $rows = null;

    public function authorize(): bool
    {
        return $this->user()->can('create', Work::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'uuid'],
            ...$this->duplicateRules(),
            ...$this->communityTermsRules(),
        ];
    }

    /** Lo confirmado en la vista previa. Caducado o de otro usuario: hay que volver a subir el archivo */
    public function rows(): array
    {
        return $this->rows ??= app(CsvWorkImportService::class)->confirmed($this->user()->id, (string) $this->input('token'))
            ?? throw ValidationException::withMessages(['token' => __('entities.csv.expired')]);
    }

    /** @return string[] */
    protected function duplicateNames(): array
    {
        return array_map(fn(string $name) => "«{$name}»", app(CsvWorkImportService::class)->duplicateNames($this->rows()));
    }
}
