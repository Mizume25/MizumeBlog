<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\AdultContentRestricted;
use App\Filters\UserFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Filters\WorkFilterRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Series;
use App\Models\Tag;
use App\Models\Work;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use App\Filters\WorkFilters;
use App\Filters\PostFilter;
use App\Http\Requests\Filters\PostFilterRequest;
use App\Models\User;
use App\Services\MarkdownService;
use App\Support\PageMeta;
use Storage;

use function PHPUnit\Framework\isEmpty;

class WorkController extends Controller
{
    /**
     * Lista de Obras 
     */
    public function index(WorkFilterRequest $request)
    {
        $filters = $request->filters();
        $user = $request->user();

        $filter = new WorkFilters($filters);

        // Sin las obras para adultos si no tiene edad: ni en la lista, ni en el total, ni en las páginas
        $paginated = $filter
            ->apply(Work::query()->visibleTo($user)->with(['media', 'tags', 'authors' => fn($q) => $q->withRestriction($user)]))
            ->paginate(6)
            ->withQueryString();

        // Las etiquetas usadas solo en obras para adultos tampoco salen en los filtros
        $tags = Tag::whereHas('works', fn($q) => $q->visibleTo($user))->alphabetical()->get();

        // filled() descarta null, '' y arrays vacíos (tags: [])
        $active = array_filter($filters, fn($v) => filled($v));

        // now() en vez de flash() para que el mensaje no sobreviva a la siguiente petición
        if (!empty($active)) {
            $series = isset($active['series']) ? Series::find($active['series'], ['id', 'name']) : null;
            session()->now('success', $this->message($active, $paginated->total(), $tags, $series));
        }

        return Inertia::render('works/index', [
            'paginated' => $paginated,
            'tags'      => $tags,
            'filters'   => (object) $filters,
            'series'    => Series::filterOptions($user),
        ]);
    }

    /**
     * Vista de Work
     */
    public function show(PostFilterRequest $request, Work $work, MarkdownService $markdown)
    {
        $user = $request->user();

        // Obra para adultos sin edad para verla: página de no disponible, sin título, portada ni sinopsis
        AdultContentRestricted::unless($work->is_adult, $user);

        $work->load(['authors' => fn($q) => $q->withRestriction($user)]);

        // Crédito de la portada (p. ej. «Hardcover», con enlace a su ficha). La tortuga y las subidas sin artista no tienen
        $work->setAttribute('cover_credit', $work->getFirstMedia('cover')?->credit);

        // «Datos de Hardcover ↗»: enlace a la ficha de la que se importó
        $work->setAttribute('external_source', ($reference = $work->externalReference) ? [
            'name'    => $reference->source->label(),
            'url'     => $reference->url,
            // Licencia que obliga a citar la fuente (VNDB)
            'license' => $reference->source->license(),
        ] : null);
        
        // Su serie y su universo, con las demás obras
        $work->setAttribute('groups', Series::groupsOf($work, $user));
        $work->unsetRelation('series');

        $filters = $request->validated();

        /** Posts publicados de este work, filtrables por nombre de usuario (?search=) */
        $paginated = (new PostFilter($filters))
            ->apply(
                $work->posts()
                    ->publishPosts()
                    ->with('user:id,uuid,name')
                    ->orderByRaw('featured_at IS NULL')   // primero los destacados
                    ->latest('featured_at')
                    ->latest('publish_date')
                    ->getQuery()
            )
            ->paginate(6)
            ->withQueryString()
            // Etiquetas ES / EN: idiomas con contenido (solo los posts de esta página)
            ->through(fn(Post $post) => $post->setAttribute('locales', $markdown->locales($post)));


        $users = User::query()
            ->whereHas('posts', fn($q) => $q->publishPosts()->where('work_id', $work->id))
            ->get(['id', 'uuid', 'name']);

      
        if (filled($filters['search'] ?? null)) {
            session()->now('success', __('filters.users.applied', [
                'filters' => __('filters.users.messages.search') . ": {$filters['search']}",
                'total'   => $paginated->total(),
            ]));
        }

        return Inertia::render('works/show/index', [
            'work'      => $work,
            'paginated' => $paginated,
            'users'     => $users,
            'filters'   => (object) $filters,
            'community' => $this->community($request, $work, $users->count()),
        ])->withViewData('meta', fn() => PageMeta::forWork($work));
    }

    /**
     * Cabecera del show (columna derecha): la obra en la comunidad, lo que la carta no cuenta.
     * - posts / readers / last: publicaciones publicadas, cuántos han escrito y la más reciente
     * - ownPost: URL del post de quien mira sobre esta obra (un editor solo escribe uno por obra)
     */
    private function community(Request $request, Work $work, int $readers): array
    {
        $published = $work->posts()->publishPosts();

        $last = (clone $published)->with('user:id,name')->latest('publish_date')->first();

        $user = $request->user();
        $own = $user ? $work->posts()->where('user_id', $user->id)->first() : null;

        return [
            'posts'   => (clone $published)->count(),
            'readers' => $readers,
            'last'    => $last ? [
                'date' => substr((string) $last->publish_date, 0, 10),
                'user' => $last->user?->name,
                'url'  => route('works.posts.show', [$work, $last->id]),
            ] : null,
            'ownPost' => $own?->showUrl($user),
        ];
    }

    private function message(array $filters, int $total, Collection $tags, ?Series $series): string
    {
        $parts = [];

        foreach ($filters as $k => $v) {
           
            $value = match ($k) {
                'category' => __("filters.works.categories.{$v}"),
                'medium'   => __("filters.works.mediums.{$v}"),
                'tags'     => $tags->whereIn('id', array_map('intval', $v))->pluck('name')->implode(', '),
                'series'   => $series?->name,
                'adult'    => __("filters.works.adult.{$v}"),
                default    => $v,
            };

            $parts[] = __("filters.works.messages.{$k}") . ": {$value}";
        }

        return trans_choice('filters.works.applied', $total, [
            'filters' => implode(' · ', $parts),
            'total'   => $total,
        ]);
    }
}
