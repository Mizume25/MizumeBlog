<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExternalSource;
use App\Enums\RevisionAction;
use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreWork;
use App\Http\Requests\Update\UpdateWork;
use App\Models\Author;
use App\Models\Series;
use App\Models\Tag;
use App\Models\Work;
use App\Services\CsvWorkImportService;
use App\Services\External\Api\AniList;
use App\Services\External\Api\HardCover;
use App\Services\External\Api\Vndb;
use App\Services\RevisionService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * CRUD de obras desde el taller. Todo cambio se guarda al momento a través de RevisionService,
 * que deja el ticket y pone el aviso «sin moderar» si no lo hace un administrador.
 */
class WorkController extends Controller
{
    use SharesConsentTerms;

    public function __construct(private RevisionService $revisions) {}

    /**
     * Vista de Formulario para crear un Work
     */
    public function create()
    {
        $this->authorize('create', Work::class);

        return Inertia::render('panel/workshop/entities/work/create', [
            ...$this->values(),
            ...$this->communityTermsProps(),
            // «Buscar en…»: solo las fuentes encendidas en .env. Sin ninguna no hay botón
            'importSources' => array_keys(array_filter([
                ExternalSource::Hardcover->value => HardCover::enabled(),
                ExternalSource::AniList->value   => AniList::enabled(),
                ExternalSource::Vndb->value      => Vndb::enabled(),
            ])),
            // Importar CSV: obras por archivo (CsvWorkImportService)
            'csvMaxRows' => CsvWorkImportService::MAX_ROWS,
            // Plantilla para descargar (public/Plantilla.csv)
            'csvTemplate' => asset(CsvWorkImportService::TEMPLATE),
        ]);
    }

    /**
     * Crear un Work
     */
    public function store(StoreWork $request): RedirectResponse
    {
        $work = $this->revisions->record(new Work, RevisionAction::Create, fn(Work $work) => $this->save($work, $request));

        return to_route('panel.works.edit', $work)
            ->with('success', __('entities.works.create', ['name' => $work->title]));
    }

    /**
     * Vista de Formulario para editar un Work
     */
    public function edit(Work $work)
    {
        $this->authorize('update', $work);

        $work->load('media', 'authors', 'tags');

        return Inertia::render('panel/workshop/entities/work/edit', [
            ...$this->values(),
            'work' => [
                ...$work->toArray(),
                // (object): sin textos debe llegar {} y no []
                'title'   => (object) $work->getTranslations('title'),
                'sinopsi' => (object) $work->getTranslations('sinopsi'),
                // Null si está en la papelera: no se puede elegir
                'series_id' => $work->series()->value('id'),
            ],
            'displayTitle' => $work->title,
            // Textos importados que el editor no cambia (KeepsImportedTexts); null si no hay o es administrador
            'imported'     => $work->importedTexts(auth()->user()),
            'publish_date' => $work->publish_date?->format('Y-m-d'),
            ...$this->communityTermsProps(),
        ]);
    }

    /**
     * Editar un Work
     */
    public function update(UpdateWork $request, Work $work): RedirectResponse
    {
        $this->revisions->record($work, RevisionAction::Update, fn(Work $work) => $this->save($work, $request));

        // Un editor menor que la marca para adultos deja de poder abrirla
        if (! $request->user()->can('update', $work)) {
            return to_route('works.index')->with('success', __('entities.works.edit', ['name' => $work->title]));
        }

        return back()->with('success', __('entities.works.edit', ['name' => $work->title]));
    }

    /**
     * Borrar un Work (a la papelera: un administrador puede restaurarlo desde su ticket).
     * No si tiene posts: son de sus autores y dejarían de poder abrirse.
     */
    public function destroy(Work $work): RedirectResponse
    {
        $this->authorize('delete', $work);

        $name = $work->title;

        if ($work->posts()->exists()) {
            return back()->with('error', __('entities.works.has_posts', ['name' => $name]));
        }

        $this->revisions->record($work, RevisionAction::Delete, fn(Work $work) => $work->delete());

        return to_route('works.index')->with('success', __('entities.works.delete', ['name' => $name]));
    }

    /** Campos, relaciones y, al final, la portada (sus archivos no se deshacen si la transacción falla) */
    private function save(Work $work, StoreWork|UpdateWork $request): void
    {
        $data = $request->validated();

        // replace: un idioma que se vacía en el formulario deja de existir
        $work->replaceTranslations('title', array_filter($data['title']));
        $work->replaceTranslations('sinopsi', array_filter($data['sinopsi'] ?? []));

        $work->fill([
            'abbreviation' => $data['abbreviation'] ?? null,
            'synonyms'     => $data['synonyms'] ?? [],
            'category'     => $data['category'],
            'medium'       => $data['medium'],
            'details'      => $data['details'] ?? [],
            'links'        => $data['links'] ?? [],
            'publish_date' => $data['publish_date'] ?? null,
            // Marcarla, cualquier editor; desmarcarla, solo un administrador (WorkPolicy::unmarkAdult)
            'is_adult'     => (bool) ($data['is_adult'] ?? false) || ($work->is_adult && ! $request->user()->can('unmarkAdult', $work)),
            // Si su serie está en la papelera no sale en el formulario: se conserva, por si se restaura
            'series_id'    => $data['series_id'] ?? ($work->series()->exists() ? null : $work->series_id),
        ])->save();

        // Los de la papelera no salen en el formulario: se conservan, por si se restauran
        $work->authors()->sync([...$data['authors'], ...$work->authors()->onlyTrashed()->pluck('authors.id')]);
        $work->tags()->sync([...$data['tags'], ...$work->tags()->onlyTrashed()->pluck('tags.id')]);

        if ($cover = $request->file('cover')) {
            $work->addMedia($cover)->toMediaCollection('cover');
        }
    }

    /**
     * Valores que necesitan los formularios
     */
    private function values(): array
    {
        return [
            'tags'    => Tag::all(),
            'authors' => Author::options(),
            'series'  => Series::options(),
        ];
    }
}
