<?php

namespace App\Http\Requests\Store;

use App\DTO\Imported\ImportedWork;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Http\Controllers\Api\HardCoverApiController;
use App\Http\Requests\Concerns\NamesEntityFields;
use App\Http\Requests\Concerns\ValidatesConsentTerms;
use App\Http\Requests\Concerns\WarnsAboutDuplicates;
use App\Models\Work;
use App\Services\External\Api\HardCover;
use App\Services\External\ApiImportService;
use App\Services\External\Mappers\HardCoverMapper;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use RuntimeException;

/**
 * «Añadir» del diálogo de Hardcover. El navegador solo envía el id del libro y lo que confirma el editor:
 * el resto se lee otra vez de Hardcover (de la caché, si acaba de elegirlo), nunca del formulario.
 */
class ImportHardCoverWork extends FormRequest
{
    use NamesEntityFields;
    use ValidatesConsentTerms;
    use WarnsAboutDuplicates;

    private ?ImportedWork $imported = null;

    public function authorize(): bool
    {
        abort_unless(HardCover::enabled(), 404);

        return $this->user()->can('create', Work::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id'       => ['required', 'integer', 'min:1'],
            'category' => ['required', Rule::enum(WorkCategory::class)],
            'medium'   => ['required', Rule::enum(WorkMedium::class)],
            ...$this->duplicateRules(),
            ...$this->communityTermsRules(),
        ];
    }

    /** El mismo libro no se añade dos veces (ExternalReference). Si está en la papelera, se restaura desde su ticket */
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
                }
            },
        ];
    }

    public function attributes(): array
    {
        return $this->entityAttributes('works', ['category', 'medium']);
    }

    /** El libro ya convertido. Si Hardcover no responde o no existe, el error sale en `id` */
    public function imported(): ImportedWork
    {
        if ($this->imported) {
            return $this->imported;
        }

        try {
            $book = app(HardCover::class)->fetch($this->integer('id'));
        } catch (RuntimeException $e) {
            report($e);

            throw ValidationException::withMessages(['id' => HardCoverApiController::unavailableMessage($e)]);
        }

        if ($book === null) {
            throw ValidationException::withMessages(['id' => __('entities.import.not_found')]);
        }

        return $this->imported = HardCoverMapper::toImported($book);
    }

    /** @return string[] */
    protected function duplicateNames(): array
    {
        return collect(app(ApiImportService::class)->duplicates($this->imported()->title, $this->imported()->synonyms, $this->enum('medium', WorkMedium::class)))
            ->map(fn(array $work) => "«{$work['title']}»" . ($work['trashed'] ? ' ' . __('entities.in_trash') : ''))
            ->all();
    }
}
