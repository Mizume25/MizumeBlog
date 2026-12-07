<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreConsentTerm;
use App\Http\Requests\Update\UpdateConsentTerm;
use App\Models\ConsentTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Términos y condiciones de uso (consent_terms): los checkbox de los formularios
 * (ver terminos_de_aceptacion en CLAUDE.md). Solo administradores (role:admin en las rutas).
 *
 * La lista está en Backoffice › Accesibilidad web; crear y editar tienen página propia.
 */
class ConsentTermController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('panel/backoffice/consent-terms/create');
    }

    public function store(StoreConsentTerm $request): RedirectResponse
    {
        return DB::transaction(function () use ($request) {
            $term = ConsentTerm::create($request->validated());

            return to_route('panel.backoffice.accessibility')
                ->with('success', __('entities.consent_terms.create', ['name' => $this->excerpt($term)]));
        }, 3);
    }

    public function edit(ConsentTerm $consentTerm): Response
    {
        return Inertia::render('panel/backoffice/consent-terms/edit', [
            'term' => [
                'id'       => $consentTerm->id,
                'context'  => $consentTerm->context,
                // Todas las traducciones: el formulario edita ambos idiomas
                'body'     => $consentTerm->getTranslations('body'),
                'position' => $consentTerm->position,
                'active'   => $consentTerm->active,
            ],
        ]);
    }

    public function update(ConsentTerm $consentTerm, UpdateConsentTerm $request): RedirectResponse
    {
        return DB::transaction(function () use ($request, $consentTerm) {
            $data = $request->validated();

            // replace: un idioma que se vacía en el formulario deja de existir (setTranslations lo conservaría)
            $consentTerm->replaceTranslations('body', $data['body']);
            $consentTerm->fill(collect($data)->except('body')->all())->save();

            return back()->with('success', __('entities.consent_terms.edit', ['name' => $this->excerpt($consentTerm)]));
        }, 3);
    }

    public function destroy(ConsentTerm $consentTerm): RedirectResponse
    {
        $name = $this->excerpt($consentTerm);

        $consentTerm->delete();

        return to_route('panel.backoffice.accessibility')
            ->with('success', __('entities.consent_terms.delete', ['name' => $name]));
    }

    /** Principio del texto para los mensajes (el body puede ser largo) */
    private function excerpt(ConsentTerm $term): string
    {
        return Str::limit((string) $term->body, 40);
    }
}
