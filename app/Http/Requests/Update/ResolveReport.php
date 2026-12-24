<?php

namespace App\Http\Requests\Update;

use App\Enums\ReportOutcome;
use App\Services\ReportService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Cerrar un reporte (Admin\ReportController::resolve / reject).
 * Las notas dicen qué se ha hecho (internas): obligatorias al rechazar, opcionales al darlo por resuelto.
 * Al darlo por resuelto se elige el resultado (outcome) y, salvo en «corregido», el mensaje para el autor.
 * Solo administradores (role:admin en las rutas).
 */
class ResolveReport extends FormRequest
{
    public const NOTES_MAX = 2000;
    public const AUTHOR_MESSAGE_MAX = 2000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rejecting = $this->routeIs('panel.backoffice.reports.reject');

        return [
            'outcome' => $rejecting ? ['exclude'] : ['required', Rule::enum(ReportOutcome::class)],
            'author_message' => $rejecting ? ['exclude'] : [
                Rule::requiredIf(fn() => ReportOutcome::tryFrom((string) $this->input('outcome'))?->needsMessage() ?? false),
                'nullable',
                'string',
                'max:' . self::AUTHOR_MESSAGE_MAX,
            ],
            'notes' => [
                $rejecting ? 'required' : 'nullable',
                'string',
                'max:' . self::NOTES_MAX,
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // No se le puede pedir que corrija (ni avisar de una falta) a quien no puede editar el post
                if (! $this->routeIs('panel.backoffice.reports.reject')
                    && $this->input('outcome') === ReportOutcome::AuthorAction->value
                    && ! app(ReportService::class)->canAskAuthor($this->route('report'))) {
                    $validator->errors()->add('outcome', __('entities.reports.author_cannot'));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'notes'          => __('entities.reports.notes'),
            'outcome'        => __('entities.reports.fields.outcome'),
            'author_message' => __('entities.reports.fields.author_message'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $clean = fn(mixed $text) => filled($text) ? trim((string) $text) : null;

        $this->merge(['notes' => $clean($this->notes), 'author_message' => $clean($this->author_message)]);
    }
}
