<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\ConsentContext;
use App\Models\ConsentTerm;

/**
 * Props de los checkbox de condiciones para los formularios (ver terminos_de_aceptacion en CLAUDE.md).
 * Solo los métodos que pintan el formulario las pasan: store / update no cambian,
 * la exigencia y el registro de la aceptación están en el FormRequest (ValidatesConsentTerms).
 */
trait SharesConsentTerms
{
    /** Work / Author / Tag: términos de comunidad y si el usuario aún tiene que aceptarlos */
    protected function communityTermsProps(): array
    {
        return [
            'consentTerms'        => ConsentTerm::forForm(ConsentContext::EntityContribution),
            'needsCommunityTerms' => request()->user()->needsCommunityTerms(),
        ];
    }

    /** Post: se aceptan en cada publicación, así que no hace falta needs* */
    protected function postTermsProps(): array
    {
        return [
            'consentTerms' => ConsentTerm::forForm(ConsentContext::PostCreate),
        ];
    }
}
