<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Gestor de imágenes de un post (colección 'gallery'): lo que envía PostGalleryManager
 * desde el formulario del post (crear y editar).
 *
 * La lista que llega ES la galería final, en su orden:
 * - { id }                → imagen que ya estaba: solo cambia su texto alternativo y su posición.
 * - { id, file | media_id } → reemplazo: imagen nueva con el nombre del archivo nuevo. Las referencias
 *                           ![alt](media:clave) del markdown pasan a la clave nueva.
 * - { file, ref }         → subida del ordenador. ref = nombre del archivo original (el del .md).
 * - crop                  → recorte { x, y, width, height } en %, o null = imagen entera. Vale para
 *                           cualquiera de los casos; si no llega, no se toca (Media::applyCrop).
 * - { media_id }          → de la mediateca. Si nadie la usaba, pasa a ser de este post
 *                           (Media::moveToGallery); si es de otro contenido, se copia en la galería (igual que MarkdownService::galleryKey),
 *                           así borrarla del post nunca afecta a la original ni a otro contenido.
 * - Las que estaban y no llegan → se borran de la galería (solo de este post) y se quitan sus
 *   referencias del markdown en todos los idiomas. Solo las que el formulario conocía ($known):
 *   una imagen subida desde el editor mientras el formulario estaba abierto se conserva (al final).
 *
 * Que llegue no basta para ser del post: tras guardar el contenido, releaseUnused suelta las que no aparecen en él.
 */
class PostGalleryService
{
    public function __construct(private MarkdownService $markdown) {}

    /**
     * @param array<int, array{id?: ?int, media_id?: ?int, file?: ?UploadedFile, ref?: ?string, alt?: ?array, crop?: ?array}> $images
     * @param int[]|null $known Ids de la galería que tenía el formulario al abrirse; null = todas
     * @return array{aliases: array<string, string>, copies: int[]} Nombres anteriores de las imágenes que han cambiado
     *         (para el .md de la misma petición, ver MarkdownService::import) y copias recién hechas (ver releaseUnused)
     */
    public function sync(Post $post, array $images, ?array $known = null): array
    {
        $gallery = $post->getMedia('gallery')->keyBy('id');
        $order = [];
        $replaced = [];
        $renamed = [];
        $aliases = [];
        $copies = [];

        foreach (array_values($images) as $i => $image) {
            $current = isset($image['id']) ? $gallery->get($image['id']) : null;
            $alt = Media::altProperties($image['alt'] ?? null);

            $file = $image['file'] ?? null;
            $source = isset($image['media_id']) ? Media::find($image['media_id']) : null;

            // Sin archivo nuevo: la misma imagen, con su texto alternativo
            if ($current && ! $file && ! $source) {
                $this->setAlt($current, $alt);
                $this->setCrop($current, $image);
                $order[] = $current->id;
                continue;
            }

            $name = $file?->getClientOriginalName() ?? $source->file_name ?? $image['ref'] ?? '';
            $key = $this->keyFor($post, $name, $current);

            $new = $file
                ? $this->upload($post, $file, $key, $alt)
                : $this->take($post, $source, $key, $alt, "images.{$i}.media_id");

            $this->setCrop($new, $image);

            if (! $file && $new->id !== $source->id) {
                $copies[] = $new->id;
            }

            if ($current) {
                $replaced[] = $current->id;
                $old = Str::slug($current->name);
                $aliases += [mb_strtolower($current->file_name) => $key, $old => $key];

                if ($old !== $key) {
                    $renamed[$old] = $key;
                }
            }

            // El .md puede citar el archivo que había en este hueco antes de cambiarlo
            if (filled($image['ref'] ?? null)) {
                $aliases += [mb_strtolower($image['ref']) => $key, Str::slug(pathinfo($image['ref'], PATHINFO_FILENAME)) => $key];
            }

            $order[] = $new->id;

            // uniqueMediaKey mira la galería cargada: la siguiente imagen debe ver esta
            $post->load('media');
        }

        // Reemplazadas: fuera, y el markdown pasa a citar la nueva
        $gallery->only($replaced)->each->delete();
        $this->markdown->renameImages($post, $renamed);

        // Borradas: fuera de la galería y del markdown. Las que el formulario no conocía se quedan, al final
        $missing = $gallery->except([...$order, ...$replaced]);
        $deleted = $known === null ? $missing : $missing->only($known);
        $order = [...$order, ...$missing->except($deleted->modelKeys())->modelKeys()];
        $deleted->each->delete();
        $this->markdown->forgetImages($post, $deleted->map(fn(Media $media) => Str::slug($media->name))->all());

        if ($order !== []) {
            Media::setNewOrder($order);
        }

        $post->load('media');

        return ['aliases' => $aliases, 'copies' => $copies];
    }

    /**
     * Suelta del post las imágenes que no aparecen en su contenido, en ningún idioma: solo son suyas las que usa.
     * Van a la mediateca y no a la basura: si el autor deshace un cambio o recupera una versión, vuelven al guardar.
     * Llamar con el contenido ya guardado.
     *
     * @param int[] $copies Copias recién hechas (sync): se borran, la original sigue en su sitio
     * @return int Imágenes que no se han asociado
     */
    public function releaseUnused(Post $post, array $copies = []): int
    {
        $post->load('media');
        $unused = $post->getMedia('gallery')->except($this->markdown->usedImages($post)->pluck('id')->all());

        if ($unused->isEmpty()) {
            return 0;
        }

        // La biografía es de un administrador: su imagen suelta es de quien la escribe
        $owner = ($post->isAuthorArticle() ? auth()->user() : null) ?? $post->user;

        foreach ($unused as $media) {
            in_array($media->id, $copies, true) ? $media->delete() : $media->moveToLibrary($post, $owner);
        }

        $post->load('media');

        return $unused->count();
    }

    /** Cambia el archivo de una imagen de la galería: nombre nuevo, mismo sitio. El recorte no se hereda, era de la anterior */
    public function replace(Media $media, UploadedFile $file, array $properties): Media
    {
        $post = $media->model;
        $old = Str::slug($media->name);
        $key = $this->keyFor($post, $file->getClientOriginalName(), $media);

        $new = $this->upload($post, $file, $key, $properties);
        $new->order_column = $media->order_column;
        $new->save();
        $media->delete();

        if ($old !== $key) {
            $this->markdown->renameImages($post, [$old => $key]);
        }

        return $new;
    }

    /** Clave libre a partir del nombre del archivo. Con el mismo nombre que la que sustituye, conserva la suya */
    private function keyFor(Post $post, string $fileName, ?Media $current): string
    {
        $name = pathinfo($fileName, PATHINFO_FILENAME);

        return $current && Str::slug($name) === Str::slug($current->name) ? $current->name : $post->uniqueMediaKey($name);
    }

    /**
     * Añade una imagen al final de la galería desde el editor de contenido (PostMediaRequest).
     *
     * @param array{name?: ?string, alt?: ?array, credit?: ?array} $data
     */
    public function add(Post $post, UploadedFile $file, array $data): Media
    {
        $name = $data['name'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        return $post->addMedia($file)
            ->usingName($post->uniqueMediaKey($name))
            ->withCustomProperties([
                ...Media::creditProperties($data['credit']['artist'] ?? null, $data['credit']['social'] ?? null),
                ...Media::altProperties($data['alt'] ?? null),
            ])
            ->toMediaCollection('gallery');
    }

    /** Imagen subida desde el ordenador del autor */
    private function upload(Post $post, UploadedFile $file, string $key, array $alt): Media
    {
        return $post->addMedia($file)
            ->usingName($key)
            ->withCustomProperties($alt)
            ->toMediaCollection('gallery');
    }

    /** Imagen de la mediateca: se asocia si estaba sin usar o se copia si es de otro contenido, con sus créditos y el texto alternativo del gestor */
    private function take(Post $post, ?Media $source, string $key, array $alt, string $field): Media
    {
        // Se comprueba antes: copy() no falla con el archivo perdido, crea una copia sin imagen válida
        if (! $source || ! Storage::disk($source->disk)->exists($source->getPathRelativeToRoot())) {
            throw ValidationException::withMessages([$field => __('entities.posts.gallery.missing')]);
        }

        if ($source->moveToGallery($post, $key)) {
            $this->setAlt($source, $alt);

            return $source;
        }

        return $source->copy($post, 'gallery', fileAdderCallback: fn($adder) => $adder
            ->usingName($key)
            ->withCustomProperties([
                ...Arr::except($source->custom_properties, [Media::ALT, Media::SOURCE, Media::CROP, Media::MODERATED, ...Media::OWN_PROPERTIES]),
                ...$alt,
                Media::SOURCE => $source->id,
            ]));
    }

    private function setCrop(Media $media, array $image): void
    {
        if (array_key_exists('crop', $image)) {
            $media->applyCrop($image['crop']);
        }
    }

    /** Sin texto en ningún idioma, el alt se borra (no queda { es: null }) */
    private function setAlt(Media $media, array $alt): void
    {
        $alt === []
            ? $media->forgetCustomProperty(Media::ALT)
            : $media->setCustomProperty(Media::ALT, $alt[Media::ALT]);

        if ($media->isDirty()) {
            $media->save();
        }
    }
}
