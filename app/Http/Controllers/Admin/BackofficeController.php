<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimStatus;
use App\Enums\PostType;
use App\Enums\ReportStatus;
use App\Enums\ViolationSeverity;
use App\Filters\ClaimFilter;
use App\Filters\ReportFilter;
use App\Filters\RevisionFilter;
use App\Http\Controllers\Concerns\SharesBackofficeContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Filters\ClaimFilterRequest;
use App\Http\Requests\Filters\ReportFilterRequest;
use App\Http\Requests\Filters\RevisionFilterRequest;
use App\Http\Requests\Filters\UserFilterRequest;
use App\Models\BannedUser;
use App\Models\Claim;
use App\Models\ConsentTerm;
use App\Models\EntityRevision;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Models\Quote;
use App\Models\ScheduledTask;
use App\Models\Work;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Backoffice: moderación y gestión global. Solo administradores (role:admin en las rutas).
 *
 * Misma estructura que el taller (PanelController): todas las pestañas comparten el layout
 * persistente BackofficeLayout y por eso todas reciben `counts`. Cada página añadirá solo
 * los datos de SU vista.
 *
 * admin → resumen · tickets → cambios en las fichas · reports → reportes · claims → reclamaciones
 * accessibility → accesibilidad web (pendiente) · policies → políticas (pendiente)
 */
class BackofficeController extends Controller
{
    use SharesBackofficeContext;

    /**
     * Pestaña de administración: resumen general (pendiente de implementar)
     */
    public function admin(UserFilterRequest $request): Response
    {
        $filters = $request->validated();

        return Inertia::render('panel/backoffice/admin', [
            'works'      => fn() => $this->homeWorks(),
            // Modo automático de la home: con booted = true la interfaz se bloquea
            'homeSchedule' => fn() => ScheduledTask::for(ScheduledTask::HOME_WORKS)->only(['booted', 'last_run_at']),
            // Citas: el número para el botón; la lista solo cuando se abre el diálogo (only: ['quotes'])
            'quoteCount' => fn() => Quote::count(),
            'quotes'     => Inertia::optional(fn() => $this->quotes()),
            'users'      => fn() => $this->users($filters),
            'userFilter' => (object) $filters,
            ...$this->context(),
        ]);
    }

    /**
     * Tabla de usuarios: paginada en servidor, filtrable por nombre / email (?search=) y rol (?role=).
     * Solo lo que pinta la tabla; banned (solo baneos en vigor) se calcula con una subconsulta (el baneo va por email).
     */
    private function users(array $filters): LengthAwarePaginator
    {
        $search = $filters['search'] ?? null;
        $role   = $filters['role'] ?? null;

        return User::query()
            ->select(['id', 'uuid', 'name', 'email', 'role', 'avatar', 'featured_quota', 'email_verified_at', 'created_at'])
            ->withCount([
                'posts',
                // Destacados que consumen cupo: los puestos por el propio autor (una sola consulta para toda la página)
                'posts as featured_count' => fn(Builder $q) => $q->featured(),
                // Faltas activas por gravedad (en la misma consulta)
                'violationLogs as light_strikes'  => fn(Builder $q) => $q->active()->where('severity', ViolationSeverity::Light),
                'violationLogs as medium_strikes' => fn(Builder $q) => $q->active()->where('severity', ViolationSeverity::Medium),
                'violationLogs as severe_strikes' => fn(Builder $q) => $q->active()->where('severity', ViolationSeverity::Severe),
            ])
            ->selectSub(
                BannedUser::query()->active()->selectRaw('count(*) > 0')->whereColumn('banned_users.email', 'users.email'),
                'banned'
            )
            ->when(filled($search), function (Builder $query) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(fn(Builder $q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when(filled($role), fn(Builder $query) => $query->where('role', $role))
            ->latest()
            ->paginate(8)
            ->withQueryString()
            ->through(fn(User $user) => [
                'id'                => $user->id,
                'uuid'              => $user->uuid,
                'name'              => $user->name,
                'email'             => $user->email,
                'role'              => $user->role,
                'avatar'            => $user->avatar,
                'featured_quota'    => $user->featured_quota,
                'featured_count'    => $user->featured_count,
                'email_verified_at' => $user->email_verified_at?->format('Y-m-d'),
                'created_at'        => $user->created_at?->format('Y-m-d'),
                'posts_count'       => $user->posts_count,
                'banned'            => (bool) $user->banned,
                'strikes'           => [
                    'light'  => $user->light_strikes,
                    'medium' => $user->medium_strikes,
                    'severe' => $user->severe_strikes,
                ],
            ]);
    }

    /**
     * Obras para curar la home: solo lo que pinta la fila (portada, título, autores),
     * ordenadas por título. Sin paginar: la paginación se hace en el cliente.
     * with('media') evita una consulta de cover_url por obra.
     */
    private function homeWorks(): Collection
    {
        return Work::query()
            ->with(['media', 'authors:authors.id,authors.name,authors.last_name,authors.pseudonym'])
            ->get(['id', 'title', 'home_at', 'home_order'])
            ->map(fn(Work $work) => [
                'id'         => $work->id,
                'title'      => $work->title,
                'cover_url'  => $work->cover_url,
                'home_at'    => $work->home_at,
                'home_order' => $work->home_order,
                'authors'    => $work->authors->map->only(['id', 'name', 'last_name', 'pseudonym'])->values(),
            ])
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->toBase();
    }

    /**
     * Citas del diálogo: las más recientes primero, con los dos idiomas (el formulario de edición los necesita).
     */
    private function quotes(): Collection
    {
        return Quote::query()->with('user:id,name')->latest()->latest('id')->get()
            ->map(fn(Quote $quote) => [
                'id'            => $quote->id,
                'quote'         => $quote->getTranslations('quote'),
                'source_title'  => $quote->source_title,
                'source_author' => $quote->source_author,
                'user'          => $quote->user?->name,
                'updated_at'    => $quote->updated_at?->toDateString(),
            ])
            ->toBase();
    }

    /**
     * Pestaña de tickets: cambios de los editores en las fichas, etiquetas e imágenes. Sin filtros,
     * los pendientes por orden de llegada. El detalle, en EntityRevisionController::show.
     */
    public function tickets(RevisionFilterRequest $request): Response|RedirectResponse
    {
        $filters = $request->validated();

        $paginated = (new RevisionFilter($filters))
            ->apply(EntityRevision::query())
            ->with(['user:id,name,email', 'revisable'])
            ->paginate(10)
            ->withQueryString();

        // Al resolver el último ticket de la última página, esa página deja de existir
        if ($paginated->currentPage() > $paginated->lastPage()) {
            return redirect($paginated->url($paginated->lastPage()));
        }

        return Inertia::render('panel/backoffice/tickets', [
            'paginated' => $paginated->through(fn(EntityRevision $revision) => [
                'id'         => $revision->id,
                'type'       => $revision->revisable_type,
                'name'       => $revision->entityName(),
                'action'     => $revision->action,
                'status'     => $revision->status,
                'source'     => $revision->source,
                'fields'     => $revision->changedFields(),
                'flagged'    => $revision->isFlagged(),
                'user'       => $revision->user?->only(['name', 'email']),
                'created_at' => $revision->created_at?->format('Y-m-d H:i'),
            ]),
            'filters' => (object) $filters,
            ...$this->context(),
        ]);
    }

    /**
     * Pestaña de reportes: moderación de toda la web (lista, solo lectura). Se cierran desde su ficha
     * (ReportController::show). Los pendientes, primero.
     */
    public function reports(ReportFilterRequest $request): Response
    {
        $filters = $request->validated();

        $paginated = (new ReportFilter($filters))
            ->apply(Report::query())
            ->with([
                'user:id,name,email',
                'posts' => fn($q) => $q->withTrashed()->select('posts.id', 'posts.title'),
            ])
            ->withCount('media')
            ->orderByRaw('status = ? desc', [ReportStatus::Pending->value])
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn(Report $report) => [
                'id'          => $report->id,
                'reason'      => $report->reason,
                'status'      => $report->status,
                'reporter'    => $report->user?->only(['name', 'email']),
                'post_title'  => $report->posts->first()?->title,
                'media_count' => $report->media_count,
                'created_at'  => $report->created_at?->format('Y-m-d'),
            ]);

        return Inertia::render('panel/backoffice/reports', [
            'paginated' => $paginated,
            'filters'   => (object) $filters,
            ...$this->context(),
        ]);
    }

    /**
     * Pestaña de claims: reclamaciones de posts e imágenes, a modo de lista (solo lectura).
     * Se resuelven desde su ficha (ClaimController::show). Las que esperan revisión, primero.
     */
    public function claims(ClaimFilterRequest $request): Response
    {
        $filters = $request->validated();

        $paginated = (new ClaimFilter($filters))
            ->apply(Claim::query())
            ->withCount(['posts', 'media'])
            ->orderByRaw('status = ? desc', [ClaimStatus::UnderReview->value])
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn(Claim $claim) => [
                'id'          => $claim->id,
                'name'        => $claim->name,
                'email'       => $claim->email,
                'status'      => $claim->status,
                'expired'     => $claim->isExpired(),
                'posts_count' => $claim->posts_count,
                'media_count' => $claim->media_count,
                'created_at'  => $claim->created_at?->format('Y-m-d'),
                'reviewed_at' => $claim->reviewed_at?->format('Y-m-d'),
            ]);

        return Inertia::render('panel/backoffice/claims', [
            'paginated' => $paginated,
            'filters'   => (object) $filters,
            ...$this->context(),
        ]);
    }

    /**
     * Pestaña de accesibilidad web (pendiente de implementar)
     */
    public function accessibility(): Response
    {
        return Inertia::render('panel/backoffice/accessibility', [
            'legalities' => fn() => $this->legalities(),
            // No se llama consentTerms: ese nombre lo lee useConsentTerms como checkbox de formulario
            'termsList'  => fn() => $this->consentTerms(),
            ...$this->context(),
        ]);
    }

    /**
     * Términos y condiciones de uso (consent_terms), activos e inactivos,
     * por contexto y en el orden del formulario. body ya en el idioma activo.
     */
    private function consentTerms(): Collection
    {
        return ConsentTerm::query()
            ->orderBy('context')
            ->orderBy('position')
            ->get(['id', 'context', 'body', 'position', 'active', 'updated_at'])
            ->map(fn(ConsentTerm $term) => [
                'id'         => $term->id,
                'context'    => $term->context,
                'body'       => $term->body,
                'position'   => $term->position,
                'active'     => $term->active,
                'updated_at' => $term->updated_at?->format('Y-m-d'),
            ])
            ->toBase();
    }

    /**
     * Posts legality (contenido legal de la web): solo lo que pinta la lista.
     * title / description llegan ya en el idioma activo.
     */
    private function legalities(): Collection
    {
        return Post::query()
            ->ofType(PostType::Legality)
            ->latest('updated_at')
            ->get(['id', 'title', 'description', 'updated_at'])
            ->map(fn(Post $post) => [
                'id'          => $post->id,
                'title'       => $post->title,
                'description' => $post->description,
                'updated_at'  => $post->updated_at?->format('Y-m-d'),
            ])
            ->toBase();
    }

    /**
     * Pestaña de políticas (pendiente de implementar)
     */
    public function policies(): Response
    {
        return Inertia::render('panel/backoffice/policies', $this->context());
    }
}
