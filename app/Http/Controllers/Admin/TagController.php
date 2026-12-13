<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RevisionAction;
use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Filters\TagFilterRequest;
use App\Models\Tag;
use Inertia\Inertia;
use App\Filters\TagFilter;
use App\Http\Requests\Store\StoreTag;
use App\Http\Requests\Update\UpdateTag;
use App\Services\RevisionService;

class TagController extends Controller
{
    use SharesConsentTerms;

    public function __construct(private RevisionService $revisions) {}

    /**
     * Vista de General
     * Index + create / edit
     */
    public function manage(TagFilterRequest $request)
    {
        $this->authorize('viewAny', Tag::class);

        $filters = $request->validated();

        $filter = new TagFilter($filters);

        $paginated = $filter
            ->apply(Tag::latest('id'))
            ->paginate(6)
            ->withQueryString();

        // now() en vez de flash() para que el mensaje no sobreviva a la siguiente petición
        if (filled($filters['search'] ?? null)) {
            [$type, $text] = $this->message($filters['search'], $paginated->total());
            session()->now($type, $text);
        }

        $raws = $paginated->map(fn($tag) => [
            'id' => $tag->id,
            'name'   => $tag->getTranslations('name'),
            'status' => $tag->status,
        ]);

        return Inertia::render('panel/workshop/entities/tag/manage', [
            'paginated' => $paginated,
            'raws' => $raws,
            'filter' => (object) $filters,
            ...$this->communityTermsProps(),
        ]);
    }

    /**
     * Crear un Tag
     */
    public function store(StoreTag $request)
    {
        $tag = $this->revisions->record(new Tag, RevisionAction::Create, fn(Tag $tag) => $tag->fill($request->validated())->save());

        return back()->with('success', __('entities.tags.create', ['name' => $tag->name]));
    }

    /**
     * Editar un Tag
     */
    public function update(Tag $tag, UpdateTag $request)
    {
        $old = $tag->name;

        $this->revisions->record($tag, RevisionAction::Update, fn(Tag $tag) => $tag->update($request->validated()));

        return back()->with('success', __('entities.tags.edit', [
            'old_name' => $old,
            'new_name' => $tag->name,
        ]));
    }

    /**
     * Borrar Tag
     */
    public function destroy(Tag $tag)
    {
        $this->authorize('delete', $tag);

        $name = $tag->name;

        $this->revisions->record($tag, RevisionAction::Delete, fn(Tag $tag) => $tag->delete());

        return back()->with('success', __('entities.tags.delete', ['name' => $name]));
    }

    /**
     * Mensaje de la búsqueda por nombre (único filtro): success si hay resultados, error si no.
     *
     * @return array{0: 'success'|'error', 1: string}
     */
    private function message(string $search, int $total): array
    {
        $filters = __('filters.tags.messages.search') . ": {$search}";

        return $total > 0
            ? ['success', trans_choice('filters.tags.applied.success', $total, ['filters' => $filters, 'total' => $total])]
            : ['error',   __('filters.tags.applied.error', ['filters' => $filters])];
    }
}
