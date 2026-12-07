<?php

namespace App\Http\Requests\Concerns;

use App\Enums\ConsentContext;
use App\Models\ConsentTerm;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Checkbox de condiciones en los FormRequest (ver terminos_de_aceptacion en CLAUDE.md).
 *
 * El formulario envía accept_terms = [ids de los términos marcados]. Se exige que estén
 * TODOS los activos del contexto: así el servidor comprueba cada checkbox, no solo uno.
 *
 * - communityTermsRules(): work / author / tag / imagen. Solo mientras needsCommunityTerms();
 *   al pasar la validación se guarda users.community_terms_accepted_at.
 * - postTermsRules(): post, en cada envío. La fecha (posts.terms_accepted_at) la pone el
 *   controlador al crear el post: aquí todavía no existe.
 *
 * Si la clase define su propio messages(), debe incluir ...$this->consentMessages().
 */
trait ValidatesConsentTerms
{
    /** true si la petición acepta las condiciones de la comunidad (lo marca communityTermsRules) */
    private bool $acceptsCommunityTerms = false;

    /** Work / Author / Tag / Imagen: obligatorio solo mientras no haya aceptado la versión vigente */
    protected function communityTermsRules(): array
    {
        if (! $this->user()->needsCommunityTerms()) {
            return ['accept_terms' => ['exclude'], 'accept_terms.*' => ['exclude']];
        }

        $this->acceptsCommunityTerms = true;

        return $this->consentRules(ConsentTerm::activeIds(ConsentContext::EntityContribution));
    }

    /** Post: obligatorio en cada envío (si hay términos activos) */
    protected function postTermsRules(): array
    {
        return $this->consentRules(ConsentTerm::activeIds(ConsentContext::PostCreate));
    }

    /** Todos los ids activos, sin repetir y sin ids ajenos al contexto */
    private function consentRules(array $ids): array
    {
        if ($ids === []) {
            return ['accept_terms' => ['exclude'], 'accept_terms.*' => ['exclude']];
        }

        return [
            'accept_terms'   => ['required', 'array', 'size:' . count($ids)],
            'accept_terms.*' => ['integer', 'distinct', Rule::in($ids)],
        ];
    }

    /** Un solo mensaje para cualquier fallo: siempre significa "marca todas las condiciones" */
    protected function consentMessages(): array
    {
        $message = __('entities.consent.required');

        return [
            'accept_terms.required' => $message,
            'accept_terms.array'    => $message,
            'accept_terms.size'     => $message,
            'accept_terms.*'        => $message,
        ];
    }

    public function messages(): array
    {
        return $this->consentMessages();
    }

    /** Validación superada: se registra la aceptación de la comunidad (es cuando el usuario la ha dado) */
    protected function passedValidation(): void
    {
        if ($this->acceptsCommunityTerms) {
            $this->user()->acceptCommunityTerms();
        }
    }

    /** accept_terms nunca llega al controlador: Model::create($request->validated()) sigue igual */
    public function validated($key = null, $default = null)
    {
        return data_get(Arr::except(parent::validated(), 'accept_terms'), $key, $default);
    }
}
