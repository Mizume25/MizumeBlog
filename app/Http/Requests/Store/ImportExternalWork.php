<?php

namespace App\Http\Requests\Store;

use App\DTO\Imported\ImportedWork;
use App\Enums\ExternalSource;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Http\Controllers\Api\ExternalWorkController;
use App\Http\Requests\Concerns\NamesEntityFields;
use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\WarnsAboutDuplicates;
use App\Models\Work;
use App\Services\External\ApiImportService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use RuntimeException;

/**
 * «Añadir» del diálogo de una API externa. El navegador solo envía el id y lo que confirma el editor:
 * el resto se lee otra vez de la fuente (de la caché, si acaba de elegirla), nunca del formulario.
 */
abstract class ImportExternalWork extends FormRequest
{
    use NamesEntityFields;
    use ValidatesConsentTerms;
    use WarnsAboutDuplicates;

    private ?ImportedWork $imported = null;

    abstract protected function source(): ExternalSource;

    abstract protected function enabled(): bool;

    /** La obra de ese `id` ya convertida, o null si no existe. Puede lanzar RuntimeException si la fuente falla */
    abstract protected function fetch(): ?ImportedWork;

    abstract public function category(): WorkCategory;

    abstract public function medium(): WorkMedium;

    /** Las del id y, si los elige el editor, categoría y medio */
    abstract protected function sourceRules(): array;

    public function authorize(): bool
    {
        abort_unless($this->enabled(), 404);

        return $this->user()->can('create', Work::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->sourceRules(),
            // Opcionales: uno de los títulos alternativos de la obra (after)
            'title_es'     => ['nullable', 'string', 'min:2', 'max:255'],
            'abbreviation' => ['nullable', 'string', 'min:2', 'max:15'],
            ...$this->duplicateRules(),
            ...$this->communityTermsRules(),
        ];
    }

    /** La misma obra no se añade dos veces (ExternalReference). Si está en la papelera, se restaura desde su ticket */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Solo si falla el id: el aviso de duplicado (confirm_duplicate) también saltará, y este manda
                if ($validator->errors()->has('id')) {
                    return;
                }

                if ($work = app(ApiImportService::class)->importedWork($this->imported())) {
                    $validator->errors()->add('id', __($work['trashed'] ? 'entities.import.already_trashed' : 'entities.import.already', ['name' => $work['title']]));

                    return;
                }

                // Se eligen de una lista: nunca un texto escrito por el navegador
                foreach (['title_es', 'abbreviation'] as $field) {
                    if ($this->filled($field) && ! $validator->errors()->has($field) && ! in_array($this->input($field), $this->imported()->synonyms, true)) {
                        $validator->errors()->add($field, __('validation.in', ['attribute' => $validator->getDisplayableAttribute($field)]));
                    }
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            ...$this->entityAttributes('works', ['category', 'medium', 'abbreviation']),
            'title_es' => __('entities.works.fields.title'),
        ];
    }

    /** Si la fuente no responde o la obra no existe, el error sale en `id` */
    public function imported(): ImportedWork
    {
        if ($this->imported) {
            return $this->imported;
        }

        try {
            $imported = $this->fetch();
        } catch (RuntimeException $e) {
            report($e);

            throw ValidationException::withMessages(['id' => ExternalWorkController::unavailableMessage($e, $this->source())]);
        }

        return $this->imported = $imported
            ?? throw ValidationException::withMessages(['id' => ExternalWorkController::notFoundMessage($this->source())]);
    }

    /** Medio con el que se buscan repetidas. null si el enviado no es válido: ya falla su regla */
    protected function comparableMedium(): ?WorkMedium
    {
        return $this->medium();
    }

    /** @return string[] */
    protected function duplicateNames(): array
    {
        return collect(app(ApiImportService::class)->duplicates($this->imported()->title, $this->imported()->synonyms, $this->comparableMedium()))
            ->map(fn(array $work) => "«{$work['title']}»" . ($work['trashed'] ? ' ' . __('entities.in_trash') : ''))
            ->all();
    }
}
