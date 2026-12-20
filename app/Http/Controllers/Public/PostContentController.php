<?php

namespace App\Http\Controllers\Public;

use App\Enums\PostType;
use App\Http\Controllers\Concerns\SavesPostContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Posts\PostContentRequest;
use App\Http\Requests\Posts\PostMediaRequest;
use App\Models\Post;
use App\Services\ContentHistoryService;
use App\Services\MarkdownService;
use App\Services\PostGalleryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Editor de contenido fuera de una obra o un autor:
 * - páginas del sitio (textos legales y community): las escribe cualquier administrador.
 * - versiones anteriores de cualquier post: para quien puede escribirlo.
 */
class PostContentController extends Controller
{
    use SavesPostContent;

    public function __construct(private MarkdownService $markdown) {}

    public function update(PostContentRequest $request, Post $post): JsonResponse
    {
        $data = $request->validated();

        return $this->contentSaved($post, $data['locale'], $this->writePostContent($this->markdown, $post, $data));
    }

    public function storeMedia(PostMediaRequest $request, Post $post, PostGalleryService $gallery): JsonResponse
    {
        $media = $gallery->add($post, $request->file('image'), $request->validated());

        return response()->json(['media' => $media->withoutRelations()], 201);
    }

    /** Textos legales: avisar en la home de que han cambiado, o quitar el aviso (términos, 3.5) */
    public function announce(Request $request, Post $post): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() && $post->type === PostType::Legality, 403);

        $announce = $request->validate(['announce' => ['required', 'boolean']])['announce'];

        $post->forceFill(['announced_at' => $announce ? now() : null])->save();

        return back()->with('success', __($announce ? 'entities.posts.announced' : 'entities.posts.not_announced'));
    }

    /** Versiones anteriores de un idioma, listas para cargarlas en el editor */
    public function versions(Request $request, Post $post, ContentHistoryService $history): JsonResponse
    {
        abort_unless($post->canBeWrittenBy($request->user()), 403);

        $data = $request->validate(['locale' => ['required', Rule::in(config('app.available_locales'))]]);

        return response()->json([
            'versions' => array_map(
                fn(array $version) => [...$version, 'content' => $this->markdown->editable($post, $version['content'])],
                $history->all($post, $data['locale']),
            ),
        ]);
    }
}
