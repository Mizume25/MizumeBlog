<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RevisionAction;
use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreAuthor;
use App\Http\Requests\Update\UpdateAuthor;
use App\Models\Author;
use App\Models\Work;
use App\Services\RevisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;

/**
 * CRUD de autores desde el taller. Todo cambio se guarda al momento a través de RevisionService,
 * que deja el ticket y pone el aviso «sin moderar» si no lo hace un administrador.
 */
class AuthorController extends Controller
{
    use SharesConsentTerms;

    public function __construct(private RevisionService $revisions) {}

    /**
     * Vista de Formulario para crear un Author
     */
    public function create()
    {
        $this->authorize('create', Author::class);

        return Inertia::render('panel/workshop/entities/author/create', [
            'works' => $this->works(),
            ...$this->communityTermsProps(),
        ]);
    }

    /**
     * Crear un Author
     */
    public function store(StoreAuthor $request): RedirectResponse
    {
        $author = $this->revisions->record(new Author, RevisionAction::Create, fn(Author $author) => $this->save($author, $request));

        return to_route('panel.authors.edit', $author)
            ->with('success', __('entities.authors.create', ['name' => $author->display_name]));
    }

    /**
     * Vista de Formulario para editar un Author
     */
    public function edit(Author $author)
    {
        $this->authorize('update', $author);

        $author->load('media');

        return Inertia::render('panel/workshop/entities/author/edit', [
            'author' => [
                ...$author->toArray(),
                'description' => (object) $author->getTranslations('description'),
                'works'       => $author->works()->pluck('works.id'),
            ],
            'works' => $this->works(),
            'displayName' => $author->display_name,
            'imported'    => $author->importedTexts(auth()->user()),
            // Su biografía, para abrir su formulario; null si aún no la tiene
            'articleId' => $author->article()->value('id'),
            ...$this->communityTermsProps(),
        ]);
    }

    /**
     * Editar un Author
     */
    public function update(UpdateAuthor $request, Author $author): RedirectResponse
    {
        $this->revisions->record($author, RevisionAction::Update, fn(Author $author) => $this->save($author, $request));

        return back()->with('success', __('entities.authors.edit', ['name' => $author->display_name]));
    }

    /**
     * Borrar un Author (a la papelera: un administrador puede restaurarlo desde su ticket).
     * No si tiene un artículo: dejaría de poder abrirse.
     */
    public function destroy(Author $author): RedirectResponse
    {
        $this->authorize('delete', $author);

        $name = $author->display_name;

        if ($author->hasLiveArticle()) {
            return back()->with('error', __('entities.authors.has_article', ['name' => $name]));
        }

        $this->revisions->record($author, RevisionAction::Delete, fn(Author $author) => $author->delete());

        return to_route('authors.index')->with('success', __('entities.authors.delete', ['name' => $name]));
    }

    /** Campos, obras y, al final, la foto (sus archivos no se deshacen si la transacción falla) */
    private function save(Author $author, StoreAuthor|UpdateAuthor $request): void
    {
        $data = $request->validated();

        // replace: un idioma que se vacía en el formulario deja de existir
        $author->replaceTranslations('description', array_filter($data['description'] ?? []));

        $author->fill([
            'name'       => $data['name'] ?? null,
            'last_name'  => $data['last_name'] ?? null,
            'pseudonym'  => $data['pseudonym'] ?? null,
            'birth_year' => $data['birth_year'] ?? null,
        ])->save();

        // Las de la papelera no salen en el formulario: se conservan, por si se restauran
        $author->works()->sync([...($data['works'] ?? []), ...$author->works()->onlyTrashed()->pluck('works.id')]);

        if ($profile = $request->file('profile')) {
            $author->addMedia($profile)->toMediaCollection('profile');
        }
    }

    /**
     * Obras que se pueden asociar: solo lo que pinta la galería, ordenadas por título.
     * with('media') evita una consulta de cover_url por obra.
     */
    private function works(): Collection
    {
        return Work::query()
            ->with('media')
            ->get(['id', 'title', 'abbreviation', 'synonyms', 'medium'])
            ->map(fn(Work $work) => [
                'id'           => $work->id,
                'title'        => $work->title,
                'abbreviation' => $work->abbreviation,
                'synonyms'     => $work->synonyms,
                'medium'       => $work->medium,
                'cover_url'    => $work->cover_url,
            ])
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->toBase();
    }
}
