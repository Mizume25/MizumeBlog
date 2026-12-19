<?php

namespace App\Http\Controllers\Public;

use App\Filters\PolicyFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Filters\PolicyFilterRequest;
use App\Models\Post;
use App\Services\MarkdownService;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Políticas de la app (posts policies): índice público y lector por su code.
 * El code es el título como slug (Gestión Post → gestion-post).
 */
class PolicyController extends Controller
{
    private const PER_PAGE = 9;

    public function __construct(private MarkdownService $service) {}

    /** Índice: solo políticas publicadas y con code (sin code no tienen página propia). */
    public function index(PolicyFilterRequest $request)
    {
        $filters = $request->validated();

        $query = Post::policies()
            ->publishPosts()
            ->whereNotNull('code')
            ->with('user:id,uuid,name')
            ->latest('publish_date');

        $paginated = (new PolicyFilter($filters))
            ->apply($query)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('policies/index', [
            'paginated' => $paginated,
            'filters'   => (object) $filters,
        ]);
    }

    /**
     * Mismo lector que legality: el contenido vive en storage/app/private/policies/{code}/.
     * Sin publicar (borrador o programada), solo la ve un administrador.
     */
    public function show(Request $request, string $code)
    {
        $post = Post::with('user')
            ->policies()
            ->where('code', $code)
            ->firstOrFail();

        abort_unless($post->isVisibleTo($request->user()), 404);

        return Inertia::render('policies/show', [
            'post'  => $post,
            'build' => fn() => $this->service->build($post),
            'code'  => $code,
            'title' => $post->title,
        ]);
    }
}
