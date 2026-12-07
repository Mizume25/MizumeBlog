<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Work;
use Illuminate\Support\Collection;
use Inertia\Inertia;

class AuthorController extends Controller
{
    use SharesConsentTerms;

    /**
     * Vista de Formulario para crear un Author
     */
    public function create()
    {
        return Inertia::render('panel/workshop/entities/author/create', [
            'works' => $this->works(),
            ...$this->communityTermsProps(),
        ]);
    }

    /**
     * Crear un Author (pendiente de implementar).
     *
     * 501 y no un método vacío: Inertia tomaría la respuesta vacía como un éxito
     * y el formulario se limpiaría sin haber guardado nada.
     */
    public function store()
    {
        abort(501);
    }

    /**
     * Vista de Formulario para editar un Author
     */
    public function edit(Author $author)
    {
        $author->load('media');

        return Inertia::render('panel/workshop/entities/author/edit', [
            'author' => [
                ...$author->toArray(),
                'description' => $author->getTranslations('description'),
                'works'       => $author->works()->pluck('works.id'),
            ],
            'works' => $this->works(),
            'displayName' => $author->display_name,
            ...$this->communityTermsProps(),
        ]);
    }

    /**
     * Proponer cambios en un Author (pendiente de implementar).
     *
     * No debe modificar la ficha: toda propuesta pasa por revisión (entity_revisions).
     */
    public function update(Author $author)
    {
        abort(501);
    }

    /**
     * Obras que se pueden asociar: solo lo que pinta la galería, ordenadas por título.
     * with('media') evita una consulta de cover_url por obra.
     */
    private function works(): Collection
    {
        return Work::query()
            ->with('media')
            ->get(['id', 'title', 'abbreviation', 'medium'])
            ->map(fn(Work $work) => [
                'id'           => $work->id,
                'title'        => $work->title,
                'abbreviation' => $work->abbreviation,
                'medium'       => $work->medium,
                'cover_url'    => $work->cover_url,
            ])
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->toBase();
    }
}
