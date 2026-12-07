<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostType;
use App\Filters\AuthorFilter;
use App\Filters\WorkFilters;
use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Filters\AuthorFilterRequest;
use App\Http\Requests\Filters\WorkFilterRequest;
use App\Models\Author;
use App\Models\Post;
use App\Models\Tag;
use App\Models\Work;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PostController extends Controller
{
    use SharesConsentTerms;

    /**
     * Crear post. Los selectores de obra y de autor (diálogos) reutilizan los filtros
     * de works.index y authors.index mediante partial reloads:
     * - Inertia::optional: no se consultan al cargar la página, solo cuando el diálogo
     *   las pide con only: ['works', 'workTags'] o only: ['authors'].
     * - Cada diálogo envía solo sus filtros, así que `search` no se cruza entre ambos.
     */
    public function create(WorkFilterRequest $workRequest, AuthorFilterRequest $authorRequest)
    {
        $user = $workRequest->user();

        return Inertia::render('panel/workshop/entities/post/create', [
            // unique(user_id, work_id): se ocultan las obras sobre las que el usuario ya escribió
            'works' => Inertia::optional(fn() => (new WorkFilters($workRequest->validated()))
                ->apply(
                    Work::query()
                        ->with('media', 'tags', 'authors')
                        ->whereDoesntHave('posts', fn($q) => $q->withTrashed()->where('user_id', $user->id))
                )
                ->paginate(6)
                ->withQueryString()),

            'workTags' => Inertia::optional(fn() => Tag::whereHas('works')->alphabetical()->get()),

            // unique(author_id): un author solo admite un artículo
            'authors' => Inertia::optional(fn() => (new AuthorFilter($authorRequest->validated()))
                ->apply(Author::query()->whereDoesntHave('article', fn($q) => $q->withTrashed()))
                ->paginate(6)
                ->withQueryString()),

            // Prop normal (no optional): los partial reloads de los diálogos no la vuelven a pedir
            ...$this->postTermsProps(),
        ]);
    }

    /**
     * Editar post: carga sus datos en PostForm.
     * - legality (contenido legal de la web): solo administradores.
     * - El resto: su autor o un administrador.
     * Guardar aún no existe (falta panel.posts.update en el controlador).
     */
    public function edit(Request $request, Post $post)
    {
        $user = $request->user();

        abort_unless(
            $user->isAdmin() || ($post->type !== PostType::Legality && $post->user_id === $user->id),
            403
        );

        $post->load(['work.media', 'work.tags', 'work.authors', 'author']);

        return Inertia::render('panel/workshop/entities/post/edit', [
            'post' => [
                'id'           => $post->id,
                // Todas las traducciones: el formulario edita ambos idiomas
                'title'        => $post->getTranslations('title'),
                'description'  => $post->getTranslations('description'),
                'publish_date' => $post->publish_date,
                'type'         => $post->type,
                // Botón azul "Ver": null si aún no se puede abrir (artículo sin publicar)
                'show_url'     => $post->showUrl(),
                'work_id'   => $post->work_id,
                'author_id' => $post->author_id,
                // Para pintar el tema actual sin abrir el diálogo (solo artículos)
                'work'      => $post->work,
                'author'    => $post->author,
            ],
        ]);
    }
}
