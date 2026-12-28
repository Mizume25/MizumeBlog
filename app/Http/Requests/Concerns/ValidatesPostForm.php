<?php

namespace App\Http\Requests\Concerns;

use App\Enums\PolicyAudience;
use App\Enums\PostType;
use App\Models\Author;
use App\Models\Post;
use App\Models\Work;
use Closure;
use App\Services\MarkdownService;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Reglas comunes de StorePost y UpdatePost (formulario PostForm). Límites = PostSchema (post-types.ts).
 *
 * - content: .md opcional en el idioma content_locale. En crear, sin él se empieza de cero.
 * - images: gestor de imágenes (PostGalleryService). La lista es la galería final, en orden.
 *   En editar solo se aplica con sync_gallery = 1 (sin gestor, la galería no se toca).
 * - Poner fecha (publicar o programar) exige Post::MIN_PUBLISH_LENGTH caracteres de texto: lo programado
 *   se publica solo. Con menos, solo puede quedar como borrador (sin fecha).
 *   Un artículo se crea siempre sin fecha (StorePost): solo se comprueba al editarlo.
 *
 * - El tema no cambia de tipo al editar: una biografía sigue siendo la de su autor (es de la comunidad) y un
 *   post de obra no pasa a ser una biografía. Además, su contenido está en carpetas distintas.
 *
 * Las condiciones (accept_terms) solo se piden al crear: StorePost añade postTermsRules().
 */
trait ValidatesPostForm
{
    /** Imágenes por envío: cada una puede llegar a 5 MB */
    public const MAX_IMAGES = 30;

    /** El post que se edita; null al crear */
    abstract protected function editingPost(): ?Post;

    /** Con tema (obra o autor). Al crear, todos menos las políticas (StorePolicy) */
    protected function isArticle(): bool
    {
        $post = $this->editingPost();

        return $post === null || $post->type === PostType::Article;
    }

    protected function isPolicy(): bool
    {
        return $this->editingPost()?->type === PostType::Policy;
    }

    protected function postRules(): array
    {
        $post = $this->editingPost();
        $article = $this->isArticle();
        // unique(user_id, work_id): el del autor del post (un admin puede editar el de otro)
        $owner = $post?->user_id ?? $this->user()->id;
        $biography = $post?->isAuthorArticle() ?? false;

        return [
            // Traducibles { es, en }: el título en al menos un idioma (zTranslatable)
            'title'          => ['required', 'array:es,en'],
            'title.es'       => ['nullable', 'required_without:title.en', 'string', 'min:2', 'max:255'],
            'title.en'       => ['nullable', 'required_without:title.es', 'string', 'min:2', 'max:255'],
            'description'    => ['nullable', 'array:es,en'],
            'description.es' => ['nullable', 'string', 'min:10', 'max:500'],
            'description.en' => ['nullable', 'string', 'min:10', 'max:500'],

            // Vacía = borrador; futura = programado. El mínimo, solo si cambia: un post antiguo se puede seguir editando
            'publish_date'   => ['nullable', 'date_format:Y-m-d',
                Rule::when($this->input('publish_date') !== substr((string) $post?->publish_date, 0, 10), 'after_or_equal:' . Post::MIN_PUBLISH_DATE)],

            // El navegador no da tipo MIME al .md en Windows: lo decide el contenido (texto) y la extensión
            'content'        => ['nullable', 'file', 'extensions:md', 'mimetypes:text/plain,text/markdown,text/x-markdown', 'max:5120'],
            'content_locale' => ['nullable', Rule::in(config('app.available_locales'))],

            // Artículo: exactamente uno de work_id / author_id (CHECK de la tabla). El resto de tipos, ninguno
            'work_id'   => $article && ! $biography
                ? ['nullable', 'integer', 'required_without:author_id', 'prohibits:author_id', Rule::exists('works', 'id')->withoutTrashed(),
                   Rule::unique('posts', 'work_id')->where('user_id', $owner)->ignore($post?->id), $this->visibleToAuthor(Work::class, $post?->work_id)]
                : ['prohibited'],
            'author_id' => $biography
                ? ['required', 'integer', Rule::in([$post->author_id])]
                : ($article && $post === null
                ? ['nullable', 'integer', 'required_without:work_id', Rule::exists('authors', 'id')->withoutTrashed(),
                   Rule::unique('posts', 'author_id'), $this->visibleToAuthor(Author::class)]
                : ['prohibited']),

            // Políticas: a quién van dirigidas
            'audience'  => $this->isPolicy() ? ['required', Rule::enum(PolicyAudience::class)] : ['prohibited'],

            'sync_gallery'      => ['nullable', 'boolean'],
            // Ids de la galería al abrir el formulario: solo esas se pueden desvincular (PostGalleryService)
            'gallery_known'     => ['nullable', 'array'],
            'gallery_known.*'   => ['integer'],
            'images'            => ['nullable', 'array', 'max:' . self::MAX_IMAGES],
            'images.*'          => ['array:id,media_id,file,ref,alt,crop'],
            // id: solo imágenes de la galería de ESTE post
            'images.*.id'       => ['nullable', 'integer', 'distinct', Rule::in($post?->getMedia('gallery')->modelKeys() ?? [])],
            // De la mediateca: solo imágenes (la mediateca es compartida entre editores, ver MediaLibraryController::library)
            'images.*.media_id' => ['nullable', 'integer',
                Rule::exists('media', 'id')->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp'])],
            'images.*.file'     => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'safe_image'],
            'images.*.ref'      => ['nullable', 'string', 'max:255'],
            'images.*.alt'      => ['nullable', 'array:es,en'],
            'images.*.alt.es'   => ['nullable', 'string', 'max:255'],
            'images.*.alt.en'   => ['nullable', 'string', 'max:255'],
            // Recorte en % de la imagen original; null = entera (Media::applyCrop lo ajusta a sus bordes)
            'images.*.crop'        => ['nullable', 'array:x,y,width,height'],
            'images.*.crop.x'      => ['required_with:images.*.crop', 'numeric', 'between:0,100'],
            'images.*.crop.y'      => ['required_with:images.*.crop', 'numeric', 'between:0,100'],
            'images.*.crop.width'  => ['required_with:images.*.crop', 'numeric', 'between:1,100'],
            'images.*.crop.height' => ['required_with:images.*.crop', 'numeric', 'between:1,100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateImages($validator);
            $this->validateContent($validator);
        });
    }

    /** Cada imagen: una que ya estaba, un archivo o una de la mediateca (y no archivo + mediateca a la vez) */
    private function validateImages(Validator $validator): void
    {
        foreach ((array) $this->input('images', []) as $i => $image) {
            $file = $this->file("images.{$i}.file");
            $media = $image['media_id'] ?? null;

            $error = match (true) {
                empty($image['id']) && ! $file && empty($media) => 'empty',
                $file && ! empty($media)                         => 'both',
                default                                          => null,
            };

            if ($error) {
                $validator->errors()->add("images.{$i}", __("entities.posts.gallery.{$error}", ['position' => (int) $i + 1]));
            }
        }
    }

    /** UTF-8 y longitud mínima para publicar */
    private function validateContent(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['content', 'publish_date'])) {
            return;
        }

        $file = $this->file('content');
        $text = $file instanceof UploadedFile ? $file->get() : null;

        if ($text !== null && ! mb_check_encoding($text, 'UTF-8')) {
            $validator->errors()->add('content', __('entities.posts.content_encoding'));
            return;
        }

        if (blank($this->input('publish_date'))) {
            return;
        }

        $length = $this->contentLength($text);

        if ($length < Post::MIN_PUBLISH_LENGTH) {
            $validator->errors()->add('publish_date', __('entities.posts.publish_short', [
                'length' => $length,
                'min'    => Post::MIN_PUBLISH_LENGTH,
            ]));
        }
    }

    /** El idioma más completo tras el envío: el .md nuevo sustituye solo al de su idioma */
    private function contentLength(?string $text): int
    {
        $markdown = app(MarkdownService::class);
        $post = $this->editingPost();

        $current = $post ? $markdown->contentLength($post, except: $text !== null ? $this->contentLocale() : null) : 0;

        return max($current, $text !== null ? $markdown->textLength($text) : 0);
    }

    /** Idioma del .md: el elegido o, si no llega, el de la interfaz */
    public function contentLocale(): string
    {
        return $this->input('content_locale') ?: app()->getLocale();
    }

    public function attributes(): array
    {
        return [
            'audience'          => __('entities.posts.audience'),
            // :position = número de la imagen en el gestor (1, 2…)
            'images.*'          => __('entities.posts.gallery.attribute'),
            'images.*.id'       => __('entities.posts.gallery.attribute'),
            'images.*.media_id' => __('entities.posts.gallery.attribute'),
            'images.*.file'     => __('entities.posts.gallery.attribute'),
            'images.*.alt.es'   => __('entities.posts.gallery.alt'),
            'images.*.alt.en'   => __('entities.posts.gallery.alt'),
            ...array_fill_keys(
                ['images.*.crop', 'images.*.crop.x', 'images.*.crop.y', 'images.*.crop.width', 'images.*.crop.height'],
                __('entities.posts.gallery.crop')
            ),
        ];
    }

    /**
     * La obra o el autor elegidos deben poder verse: un editor menor no escribe sobre obras para adultos
     * aunque envíe el id a mano. La que ya tenía el post se conserva.
     *
     * @param class-string<Work|Author> $model
     */
    private function visibleToAuthor(string $model, ?int $current = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($model, $current) {
            if ($value === null || (int) $value === $current) {
                return;
            }

            if ($model::query()->visibleTo($this->user())->whereKey($value)->doesntExist()) {
                $fail(__('validation.exists', ['attribute' => $attribute]));
            }
        };
    }
}
