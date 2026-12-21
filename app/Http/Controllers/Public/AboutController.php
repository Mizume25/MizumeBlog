<?php

namespace App\Http\Controllers\Public;

use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\MarkdownService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Páginas fijas del sitio: community y textos legales. Mismo formato que works/show/post.
 * Los administradores reciben además el contenido editable y lo escriben en la propia página
 * (PostContentController::update).
 */
class AboutController extends Controller
{
    public function __construct(private MarkdownService $markdown) {}

    public function community(Request $request): Response
    {
        $post = Post::with('user:id,uuid,name')->ofType(PostType::Community)->firstOrFail();

        return Inertia::render('community/show', $this->page($request, $post));
    }

    public function legality(Request $request, string $code): Response
    {
        $post = Post::with('user:id,uuid,name')
            ->ofType(PostType::Legality)
            ->where('code', $code)
            ->firstOrFail();

        return Inertia::render('legality/show', [
            ...$this->page($request, $post),
            'code'  => $code,
            'title' => $post->title,
            // Hasta cuándo avisa la home de que este texto ha cambiado
            'announcedUntil' => $post->announcedUntil(),
        ]);
    }

    /** Props comunes de una página del sitio */
    private function page(Request $request, Post $post): array
    {
        $user = $request->user();
        $locale = $request->query('edit_locale');
        $locale = in_array($locale, config('app.available_locales'), true) ? $locale : null;

        return [
            'post'    => $post,
            'build'   => fn() => $this->markdown->build($post),
            'locales' => fn() => $this->markdown->locales($post),
            // Contenido para el editor: solo lo reciben los administradores
            'source'  => fn() => $user && $post->canBeWrittenBy($user)
                ? $this->markdown->source($post, $locale)
                : null,
        ];
    }
}
