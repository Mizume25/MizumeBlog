<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleType;
use App\Enums\ReportStatus;
use App\Enums\PostType;
use App\Filters\MediaFilter;
use App\Filters\PostFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Filters\MediaRequest;
use App\Http\Requests\Filters\PostFilterRequest;
use App\Http\Requests\Filters\SeriesFilterRequest;
use App\Http\Requests\Update\MarkReportDone;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Post;
use App\Services\MarkdownService;
use App\Services\ReportService;
use App\Models\Report;
use App\Models\Series;
use App\Models\Work;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

/**
 * Area de trabajo - Crear - Editar - Borrar y Subir Archivos
 *
 * Todas las pestañas comparten el layout persistente WorkShopLayout,
 * por eso todas reciben `counts`. Cada página añade solo los datos de SU vista:
 * manage → resumen de actividad · posts → publicaciones · media → mediateca · series → series y universos
 * reports → reportes de sus posts y «ya lo he corregido»
 */
class PanelController extends Controller
{
    /**
     * Pestaña de administrador: resumen de actividad del usuario
     */
    public function workshop(): Response
    {
        return Inertia::render('panel/workshop/manage', [
            ...$this->context(),
            // Todos los posts: las estadísticas de bloc-info necesitan la lista completa
            'posts' => fn() => $this->content()
                ->with(['work.tags', 'media', 'comments'])
                ->latest()
                ->get()
                // Retirado: su autor lo ve en el taller
                ->each(fn(Post $post) => $post->makeVisible('hidden_reason')),
        ]);
    }

    /**
     * Pestaña de publicaciones: posts del usuario paginados, filtrables por título (?search=)
     *
     * Aquí no se busca por usuario: todos los posts son del autenticado.
     * stats y counts NO se filtran: muestran siempre los totales.
     */
    public function posts(PostFilterRequest $request, MarkdownService $markdown): Response|RedirectResponse
    {
        $filters = $request->validated();

        /** Posts del usuario filtrados por título (?search=) y estado (?status=) */
        $filter = new PostFilter($filters);

        // user: la carpeta del contenido lleva su uuid (sin cargarlo, una consulta por post al mirar los idiomas)
        $query = $this->content()
            ->with(['work.tags', 'media', 'comments', 'user:id,uuid,name']);

        $filter->applyTitle($query);
        $filter->applyPostStatus($query);
        // ?order=: en el servidor, para que ordene todas las páginas y no solo la visible
        $filter->applyOrder($query);

        $paginated = $query->paginate(8)->withQueryString()
            // Etiquetas ES / EN: idiomas con contenido (solo los posts de esta página)
            ->through(fn(Post $post) => $post->setAttribute('locales', $markdown->locales($post))->makeVisible('hidden_reason'));

        // Al borrar o restaurar el último post de una página, se vuelve a la última que existe
        if ($paginated->isEmpty() && $paginated->currentPage() > 1) {
            session()->reflash();

            return redirect($paginated->url($paginated->lastPage()));
        }

        // El orden no es un filtro: no genera mensaje de "filtros aplicados"
        $active = array_filter(Arr::except($filters, 'order'), fn($v) => filled($v));

        // now() en vez de flash() para que el mensaje no sobreviva a la siguiente petición.
        // Si se acaba de borrar o restaurar, manda ese mensaje
        if (!empty($active) && ! session()->hasAny(['success', 'error'])) {
            [$type, $text] = $this->message('posts', $active, $paginated->total());
            session()->now($type, $text);
        }

        return Inertia::render('panel/workshop/posts', [
            ...$this->context(),
            'paginated' => $paginated,
            'stats'     => fn() => $this->stats(),
            'filter'    => (object) $filters,
            // Destacados propios: límite (lo pone un admin) y usados
            'featured'  => fn() => $this->featuredSummary(),
            // Lista del diálogo: solo al abrirlo (only: ['featuredPosts'])
            'featuredPosts' => Inertia::optional(fn() => $this->featuredPosts()),
        ]);
    }

    /** @return array{quota: int, used: int} */
    private function featuredSummary(): array
    {
        $user = Auth::user();

        return [
            'quota' => (int) $user->featured_quota,
            'used'  => $user->featuredQuotaUsed(),
        ];
    }

    /**
     * Posts del diálogo de destacados, los más recientes primero: todos los artículos de obra
     * publicados del usuario y los que ya tenga destacados (Post::scopeFeaturableBy).
     *
     * @return Collection<int, array{id: int, title: string, subject: string|null, featured_at: string|null, publish_date: string|null}>
     */
    private function featuredPosts(): Collection
    {
        return Post::query()->featurableBy(Auth::user())
            ->with('work:id,title')
            ->latest('publish_date')
            ->latest('id')
            ->get()
            ->map(fn(Post $post) => [
                'id'           => $post->id,
                'title'        => $post->title,
                'subject'      => $post->work?->title,
                'featured_at'  => $post->featured_at?->toIso8601String(),
                'publish_date' => $post->publish_date,
            ])
            ->toBase();
    }

    /**
     * Pestaña de reportes: los de los posts del usuario, los pendientes primero.
     * Nunca quién reportó, su mensaje ni las notas del administrador.
     */
    public function reports(): Response
    {
        $own = fn($q) => $q->withTrashed()->where('user_id', Auth::id());

        $paginated = Report::query()
            ->whereHas('posts', $own)
            ->with(['posts' => $own])
            ->withCount('media')
            ->orderByRaw('status = ? desc', [ReportStatus::Pending->value])
            ->latest('id')
            ->paginate(10)
            ->through(function (Report $report) {
                $post = $report->posts->first();

                return [
                    'id'          => $report->id,
                    'reason'      => $report->reason,
                    'status'      => $report->status,
                    'media_count' => $report->media_count,
                    'created_at'  => $report->created_at?->format('Y-m-d'),
                    'outcome'        => $report->outcome,
                    'author_message' => $report->author_message,
                    'author_due_at'  => $report->author_due_at?->format('Y-m-d'),
                    'author_done_at' => $report->author_done_at?->format('Y-m-d'),
                    // Botón «Ya lo he corregido» (panel.workshop.reports.done)
                    'can_mark_done'  => $report->isAwaitingAuthor(),
                    'post'        => $post ? [
                        'title'    => $post->title,
                        'edit_url' => $post->trashed() ? null : route('panel.posts.edit', $post),
                        'view_url' => $post->trashed() ? null : $post->showUrl(Auth::user()),
                    ] : null,
                ];
            });

        return Inertia::render('panel/workshop/reports', [...$this->context(), 'paginated' => $paginated]);
    }

    /** El autor avisa de que ha corregido lo que le pedía un reporte */
    public function reportDone(MarkReportDone $request, Report $report, ReportService $reports): RedirectResponse
    {
        return $reports->markDone($report)
            ? back()->with('success', __('entities.reports.done'))
            : back()->with('error', __('entities.reports.not_awaiting'));
    }

    /**
     * Pestaña de mediateca: imágenes paginadas, filtrables por nombre, artista, obra y tipo
     *
     * counts NO se filtra: muestra siempre el total.
     */
    public function media(MediaRequest $request): Response
    {
        $filters = $request->validated();

        // model: lo consulta MediaPolicy::update. No se envía (makeHidden)
        $user = $request->user();

        // Sin las imágenes de obras para adultos si quien mira no puede verlas
        $query = Media::query()->visibleTo($user)->with('model')->latest('id');

        (new MediaFilter($filters))->apply($query);

        // can_update / can_delete: los botones de cada tarjeta (MediaPolicy)
        $paginated = $query->paginate(12)->withQueryString()
            ->through(function (Media $media) use ($user) {
                $media->setAttribute('can_delete', $user->can('delete', $media));
                $media->setAttribute('can_update', $media->can_delete && $media->model !== null);

                return $media->makeHidden('model');
            });

        $works = Work::options();

        // El orden no es un filtro: no genera mensaje de "filtros aplicados"
        $active = array_filter(Arr::except($filters, 'order'), fn($v) => filled($v));

        if (!empty($active)) {
            [$type, $text] = $this->message('media', $active, $paginated->total(), $works);
            session()->now($type, $text);
        }

        return Inertia::render('panel/workshop/media', [
            ...$this->context(),
            'paginated' => $paginated,
            'works'     => $works,
            'filters'   => (object) $filters,
        ]);
    }

    /**
     * Pestaña de series: universos (con sus series) y series sueltas, por nombre. ?search= mira los dos niveles.
     */
    public function series(SeriesFilterRequest $request): Response
    {
        $search = $request->validated('search');

        $paginated = Series::query()->roots()
            ->when(filled($search), fn(Builder $query) => $query->where(
                fn(Builder $q) => $q->search($search)->orWhereHas('children', fn(Builder $child) => $child->search($search)),
            ))
            ->with(['media', 'children' => fn($query) => $query->withCount('works')->orderBy('name')])
            ->withCount('works')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn(Series $series) => [
                'id'          => $series->id,
                'name'        => $series->name,
                'cover_url'   => $series->cover_url,
                'status'      => $series->isVerified() && $series->children->every(fn(Series $child) => $child->isVerified()) ? 'verified' : 'pending',
                'works_count' => $series->works_count,
                'children'    => $series->children->map(fn(Series $child) => $child->only(['id', 'name', 'works_count'])),
            ]);

        if (filled($search)) {
            [$type, $text] = $this->message('series', ['search' => $search], $paginated->total());
            session()->now($type, $text);
        }

        return Inertia::render('panel/workshop/series', [
            ...$this->context(),
            'paginated' => $paginated,
            'filters'   => (object) $request->validated(),
        ]);
    }

    /**
     * Query base: artículos de works del usuario autenticado.
     * Devuelve el builder sin ejecutar; cada acción decide get(), paginate() o count().
     */
    private function content(): HasMany
    {
        return Auth::user()->posts()->ofArticleType(ArticleType::Work);
    }


    // Estadisiticas de posts
    private function stats(): array
    {
        $today = now()->toDateString();
        $base  = $this->content();

        return [
            'publish'  => (clone $base)->whereNull('hidden_at')->whereNotNull('publish_date')->whereDate('publish_date', '<=', $today)->count(),
            'pending'  => (clone $base)->whereNull('hidden_at')->whereDate('publish_date', '>', $today)->count(),
            'drafts'   => (clone $base)->whereNull('publish_date')->count(),
            'trash'    => (clone $base)->onlyTrashed()->count(),
            'comments' => Comment::whereIn('post_id', $this->content()->select('posts.id'))->count(),
        ];
    }

    /**
     * Props que necesita el layout: un número representativo por pestaña.
     * El usuario no va aquí: ya lo comparte HandleInertiaRequests (auth.user).
     *
     * manage   → pendientes totales (reportes)
     * posts    → artículos de works del usuario
     * media    → todas las imágenes de la mediateca (no solo las del usuario)
     * series   → universos y series sueltas
     * reports  → reportes pendientes sobre sus posts
     */
    private function context(): array
    {
        return [
            'counts' => function () {
                $user = Auth::user();

                $ownPost = fn($q) => $q->where('user_id', $user->id);

                $reports  = Report::pending()->whereHas('posts', $ownPost)->count();

                return [
                    'manage'   => $reports,
                    'posts'    => $this->content()->count(),
                    'media'    => Media::count(),
                    'series'   => Series::roots()->count(),
                    'reports'  => $reports,
                ];
            },
        ];
    }

    /**
     * Mensaje de filtros aplicados: success si hay resultados, error si no.
     *
     * @param 'posts'|'media'|'series' $section Sección de lang/{locale}/filters.php
     * @param Collection|null $works   Obras {id, title}: muestra el título en vez del id (?work=)
     * @return array{0: 'success'|'error', 1: string}
     */
    private function message(string $section, array $filters, int $total, ?Collection $works = null): array
    {
        $parts = [];

        foreach ($filters as $k => $v) {
            $value = match ($k) {
                'status' => __("filters.{$section}.statuses.{$v}"),
                'type'   => __("filters.{$section}.types.{$v}"),
                'work'   => $works?->firstWhere('id', (int) $v)['title'] ?? $v,
                default  => $v,
            };

            $parts[] = __("filters.{$section}.messages.{$k}") . ": {$value}";
        }

        $filters = implode(' · ', $parts);

        return $total > 0
            ? ['success', trans_choice("filters.{$section}.applied.success", $total, ['filters' => $filters, 'total' => $total])]
            : ['error',   __("filters.{$section}.applied.error", ['filters' => $filters])];
    }
}
