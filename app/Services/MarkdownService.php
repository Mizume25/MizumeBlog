<?php

namespace App\Services;

use App\Enums\ArticleType;
use App\Enums\PostType;
use App\Models\Media;
use App\Models\Post;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class MarkdownService
{
    public function __construct(private ContentHistoryService $history) {}

    private const DISK = 'local';

    /** Idioma base: sus archivos no llevan sufijo (content.md); el resto lleva _{locale} (content_en.md) */
    private const DEFAULT_LOCALE = 'es';

    /** Versión de un archivo que aún no existe */
    private const NEW_VERSION = 'new';

    /**
     * Partes de una imagen Markdown: ![alt](destino "título").
     * El alt admite caracteres escapados (\]). Cuantificadores posesivos: un texto largo sin cerrar
     * no agota el límite de PCRE.
     */
    private const IMAGE_ALT = '!\[((?:[^\]\\\\]++|\\\\.)*+)\]';
    private const IMAGE_TITLE = '([ \t]+(?:"[^"]*"|\'[^\']*\'))?[ \t]*';

    /**
     * Maquetación propia (ver resources/js/lib/remark-post-layout.ts y Markdown\PostLayoutExtension):
     * - tamaño, pegado a la imagen: ![alt](media:clave){width=50%}. Va con ella al moverla o quitarla.
     * - alineación, al final del párrafo: Texto {align=center}
     */
    private const IMAGE_WIDTH = '(\{width=\d{1,3}%\})?';
    private const ALIGN = '/[ \t]*\{align=(?:left|center|right|justify)\}[ \t]*$/m';

    /**
     * Imagen con cualquier destino: <con espacios> o sin espacios.
     * Grupos: 1 alt · 2 destino entre <> · 3 destino sin <> · 4 título · 5 tamaño
     */
    private const IMAGE_ANY = '/' . self::IMAGE_ALT . '\((?:<([^<>\n]+)>|([^\s<>()]+))' . self::IMAGE_TITLE . '\)' . self::IMAGE_WIDTH . '/';

    /**
     * Maquetación de un post: markdown, índice (index.json) y número de secciones.
     *
     * El tipo se toma de $post->type. En los article, si no se indica $article,
     * se deduce del propio post (work_id → work · author_id → author).
     *
     * @return array{content: string, index: array, sections: int}
     */
    public function build(Post $post, ?ArticleType $article = null): array
    {
        [$content, $index] = $this->read($this->resolvePaths($post, $article ?? $post->article_type));

        $content = $this->resolveMedia($content, $post);

        return [
            'content'  => $content,
            'index'    => $index,
            'sections' => $this->countSections($content),
        ];
    }


    /**
     * Contenido editable de un post en el idioma activo.
     *
     * No sirve el de build(): ahí las imágenes que faltan son un aviso y, al guardar,
     * se perdería su referencia. Aquí se dejan como media:clave.
     *
     * Si ese idioma aún no tiene archivo, se parte del texto de otro idioma que sí lo tenga
     * (en cualquier sentido: así se crea la versión que falta, traduciendo sobre la existente).
     * Se guardará en el archivo de $locale: el otro no se toca.
     *
     * @param string|null $locale Versión a editar (botones ES / EN del editor); null = idioma de la interfaz
     * @return array{content: string, locale: string, is_fallback: bool, fallback_locale: ?string, version: string, max_bytes: int}
     */
    public function source(Post $post, ?string $locale = null): array
    {
        $disk = Storage::disk(self::DISK);
        [$content, $index] = $this->basePaths($post, $post->article_type);
        $locale ??= app()->getLocale();

        $path = $this->localePaths($content, $index, $locale)['content'];

        // Idioma del que se parte: el pedido si existe; si no, el primero que tenga archivo
        $from = $this->existingLocale($content, $index, $locale);
        $fallback = $from !== null && $from !== $locale;

        $text = $from === null ? '' : $disk->get($this->localePaths($content, $index, $from)['content']);

        return [
            'content'         => $this->editable($post, $text ?? ''),
            'locale'          => $locale,
            'is_fallback'     => $fallback,
            'fallback_locale' => $fallback ? $from : null,
            'version'         => $this->version($path),
            // Límite de una petición: el editor avisa antes de enviar (0 = sin límite)
            'max_bytes'       => ini_parse_quantity((string) ini_get('post_max_size')),
        ];
    }

    /** Markdown guardado → el que se edita: media:clave con su URL; las que faltan, sin cambios */
    public function editable(Post $post, string $content): string
    {
        return $this->resolveMedia($content, $post, keepMissing: true);
    }

    /**
     * Idiomas en los que el post tiene contenido: ['es' => true, 'en' => false].
     * Lo usan las etiquetas ES / EN de las listas y de la cabecera del post.
     *
     * @return array<string, bool>
     */
    public function locales(Post $post): array
    {
        [$content, $index] = $this->basePaths($post, $post->article_type);
        $disk = Storage::disk(self::DISK);

        $locales = [];
        foreach (config('app.available_locales') as $locale) {
            $locales[$locale] = $disk->exists($this->localePaths($content, $index, $locale)['content']);
        }

        return $locales;
    }

    /**
     * Guarda el contenido de un post en un idioma y regenera su índice.
     *
     * - Las URLs de imágenes de la mediateca vuelven a ser media:clave (ver storeMedia).
     * - La versión anterior queda en el historial (ContentHistoryService).
     * - El mismo envío repetido (la respuesta se perdió por el camino) no es un conflicto.
     *
     * @param string $version La que devolvió source(): si el archivo ha cambiado desde entonces, no se guarda
     * @return string|null Versión nueva, o null si hay conflicto
     * @throws RuntimeException si no se puede escribir
     */
    public function save(Post $post, string $locale, string $content, string $version): ?string
    {
        $paths = $this->contentPaths($post, $locale);

        // Un guardado a la vez por post: comparar la versión y escribir deben ir juntos
        return Cache::lock("post-content:{$post->id}", 30)->block(5, function () use ($post, $paths, $locale, $content, $version) {
            $current = $this->version($paths['content']);
            // Huella de lo recibido, no de lo escrito: al guardar cambian las direcciones de las imágenes
            $sent = hash('sha256', $content);
            $last = "post-content:{$post->id}:{$locale}:last";

            if ($current !== $version) {
                return Cache::get($last) === [$sent, $current] ? $current : null;
            }

            $content = $this->storeMedia(str_replace("\r\n", "\n", $content), $post);

            // Rutas del ordenador (![x](foto.png)): a media:clave si la galería la tiene; si no, fuera.
            // Las media:clave que falten se conservan: el editor las muestra y el autor decide
            $content = $this->linkImages($content, $post, dropMissingKeys: false);

            $this->replaceContent($post, $locale, $paths, $content);

            $saved = $this->version($paths['content']);
            Cache::put($last, [$sent, $saved], now()->addDay());

            return $saved;
        });
    }

    /**
     * Importa un .md subido desde el formulario del post (crear / editar) en un idioma.
     * Sobrescribe ese idioma sin comparar versiones: el archivo subido ES la versión nueva
     * (un editor abierto con la anterior recibirá 409 al guardar, en vez de pisarla).
     * La anterior queda en el historial.
     *
     * Imágenes (llamar DESPUÉS de sincronizar la galería, para que estén las subidas en la misma petición):
     * - http(s) y rutas del sitio (/…): se conservan; las de la mediateca pasan a media:clave (storeMedia).
     * - media:clave: se conserva si está en la galería; si no, se quita.
     * - Del ordenador (foto.png, ./img/foto.png, C:\…, file:, data:…): se busca en la galería por
     *   nombre de archivo; si está, pasa a media:clave; si no, se quita (técnicamente no existe).
     *
     * @param array<string, string> $aliases Nombre anterior (archivo o clave) => clave actual, de las imágenes reemplazadas
     * @return int Imágenes quitadas por no existir
     */
    public function import(Post $post, string $locale, string $content, array $aliases = []): int
    {
        $paths = $this->contentPaths($post, $locale);

        return Cache::lock("post-content:{$post->id}", 30)->block(5, function () use ($post, $paths, $locale, $content, $aliases) {
            $removed = 0;

            $content = $this->storeMedia(str_replace("\r\n", "\n", $content), $post);
            $content = $this->linkImages($content, $post, dropMissingKeys: true, removed: $removed, aliases: $aliases);

            $this->replaceContent($post, $locale, $paths, $content);

            return $removed;
        });
    }

    /**
     * Cambia el destino de cada imagen, con su alt, título y tamaño intactos (ZIP de contribuciones).
     *
     * @param callable(string): ?string $replace Destino nuevo, o null para dejarlo como está
     */
    public function rewriteImages(string $content, callable $replace): string
    {
        return preg_replace_callback(self::IMAGE_ANY, function (array $m) use ($replace) {
            $destination = ($m[2] ?? '') !== '' ? $m[2] : ($m[3] ?? '');
            $new = $replace($destination);

            return $new === null ? $m[0] : "![{$m[1]}]({$new}" . ($m[4] ?? '') . ')' . ($m[5] ?? '');
        }, $content) ?? throw new RuntimeException('No se pudieron leer las imágenes: ' . preg_last_error_msg());
    }

    /**
     * Imágenes de la galería que aparecen de verdad en el contenido, en cualquier idioma.
     *
     * @return Collection<int, Media>
     */
    public function usedImages(Post $post): Collection
    {
        $destinations = [];

        foreach (array_filter($this->raw($post)) as $content) {
            $this->rewriteImages($content, function (string $destination) use (&$destinations) {
                $destinations[$destination] = true;

                return null;
            });
        }

        return $post->getMedia('gallery')->toBase()->filter(fn(Media $media) => isset($destinations['media:' . Str::slug($media->name)])
            // Un texto antiguo puede llevar la dirección en vez de media:clave
            || collect($destinations)->keys()->contains(fn(string $url) => $this->isWebImage($url) && $this->isUrlOf($url, $media)))
            ->values();
    }

    /**
     * Pone el nombre nuevo de las imágenes reemplazadas en todos los idiomas y en las versiones anteriores.
     *
     * @param array<string, string> $keys Clave anterior => clave nueva
     */
    public function renameImages(Post $post, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        $rename = fn(string $content) => $this->rewriteImages($content, fn(string $destination) => str_starts_with($destination, 'media:')
            && isset($keys[substr($destination, 6)]) ? 'media:' . $keys[substr($destination, 6)] : null);

        $disk = Storage::disk(self::DISK);

        Cache::lock("post-content:{$post->id}", 30)->block(5, function () use ($post, $rename, $disk) {
            foreach (config('app.available_locales') as $locale) {
                $paths = $this->contentPaths($post, $locale);
                $content = $disk->get($paths['content']);

                if ($content !== null && ($new = $rename($content)) !== $content) {
                    $this->writeContent($paths, $new);
                }

                $this->history->rewrite($post, $locale, $rename);
            }
        });
    }

    /** Fuera de la web, una ruta como /storage/… no abre nada (copias: Drive y ZIP) */
    public function withAbsoluteUrls(string $content): string
    {
        return preg_replace('#\]\(/(?!/)#', '](' . url('/') . '/', $content) ?? $content;
    }

    /** Carpeta del contenido de un artículo, o null si no tiene code (sería la carpeta de todos los del usuario) */
    public function folder(Post $post): ?string
    {
        return blank($post->code) ? null : rtrim($this->articleBase($post, $post->article_type), '/');
    }

    /**
     * Quita de todos los idiomas las imágenes ![alt](media:clave) de estas claves
     * (imágenes que el autor ha borrado de la galería): así no queda el aviso de "imagen no encontrada".
     *
     * @param string[] $keys Claves (slug del nombre) de las imágenes borradas
     */
    public function forgetImages(Post $post, array $keys): void
    {
        $keys = array_values(array_unique(array_filter($keys)));

        if ($keys === []) {
            return;
        }

        $alternatives = implode('|', array_map(fn($key) => preg_quote($key, '/'), $keys));
        $pattern = '/' . self::IMAGE_ALT . '\(media:(?:' . $alternatives . ')' . self::IMAGE_TITLE . '\)' . self::IMAGE_WIDTH . '/';
        $disk = Storage::disk(self::DISK);

        Cache::lock("post-content:{$post->id}", 30)->block(5, function () use ($post, $pattern, $disk) {
            foreach (config('app.available_locales') as $locale) {
                $paths = $this->contentPaths($post, $locale);
                $content = $disk->get($paths['content']);

                if ($content === null) {
                    continue;
                }

                $clean = preg_replace($pattern, '', $content)
                    ?? throw new RuntimeException('No se pudieron quitar las imágenes: ' . preg_last_error_msg());

                if ($clean !== $content) {
                    $this->writeContent($paths, $clean);
                }
            }
        });
    }

    /**
     * Pone las imágenes del .md (todos los idiomas) en el orden de la galería (order_column),
     * que es el que muestra y edita el gestor de imágenes. El texto no se toca.
     *
     * Cada imagen ![alt](media:clave) ocupa el hueco de otra: solo cuenta el primer uso de cada clave
     * (los usos repetidos y las imágenes que el .md no cita se quedan como están).
     * Llamar con la galería ya sincronizada y el .md ya importado.
     */
    public function arrangeImages(Post $post): void
    {
        $order = $post->getMedia('gallery')->toBase()->map(fn($media) => Str::slug($media->name))->all();

        if (count($order) < 2) {
            return;
        }

        Cache::lock("post-content:{$post->id}", 30)->block(5, function () use ($post, $order) {
            $disk = Storage::disk(self::DISK);

            foreach (config('app.available_locales') as $locale) {
                $paths = $this->contentPaths($post, $locale);
                $content = $disk->get($paths['content']);

                if ($content === null) {
                    continue;
                }

                $arranged = $this->arrange($content, $order);

                if ($arranged !== $content) {
                    $this->writeContent($paths, $arranged);
                }
            }
        });
    }

    /**
     * @param string[] $order Claves de la galería en su orden
     */
    private function arrange(string $content, array $order): string
    {
        $pattern = self::IMAGE_ANY;
        $isKey = fn(array $m) => str_starts_with($destination = ($m[2] ?? '') !== '' ? $m[2] : ($m[3] ?? ''), 'media:')
            ? substr($destination, 6)
            : null;

        // Primer uso de cada clave: clave => imagen completa, en el orden del .md
        $tokens = [];
        preg_replace_callback($pattern, function (array $m) use ($isKey, $order, &$tokens) {
            $key = $isKey($m);

            if ($key !== null && in_array($key, $order, true) && ! isset($tokens[$key])) {
                $tokens[$key] = $m[0];
            }

            return $m[0];
        }, $content);

        if (count($tokens) < 2) {
            return $content;
        }

        // Claves citadas, en el orden del gestor: la i-ésima ocupa el i-ésimo hueco
        $wanted = array_values(array_filter($order, fn($key) => isset($tokens[$key])));
        $seen = [];
        $slot = 0;

        return preg_replace_callback($pattern, function (array $m) use ($isKey, $tokens, $wanted, &$seen, &$slot) {
            $key = $isKey($m);

            if ($key === null || ! isset($tokens[$key]) || isset($seen[$key])) {
                return $m[0];
            }

            $seen[$key] = true;

            return $tokens[$wanted[$slot++]];
        }, $content) ?? throw new RuntimeException('No se pudieron ordenar las imágenes: ' . preg_last_error_msg());
    }

    /**
     * Longitud del texto de un markdown: sin imágenes, marcas de alineación ni líneas vacías del editor (`<br />`) y con los espacios seguidos contados como uno.
     * Es lo que se compara con Post::MIN_PUBLISH_LENGTH.
     */
    public function textLength(string $content): int
    {
        $text = preg_replace([self::IMAGE_ANY, self::ALIGN, '#<br\s*/?>#i'], ['', '', ' '], $content) ?? $content;

        return mb_strlen(trim(preg_replace('/\s+/u', ' ', $text) ?? $text));
    }

    public function excerpt(Post $post): string
    {
        [$content] = $this->read($this->resolvePaths($post, $post->article_type));

        return $this->plainText($content);
    }

    /**
     * Markdown → texto seguido en una línea: sin encabezados, imágenes, tablas, código ni fórmulas.
     * Solo mira el comienzo: es para resúmenes, no para el texto completo.
     */
    public function plainText(string $content): string
    {
        $content = preg_replace([self::IMAGE_ANY, self::ALIGN, '/\$\$.*?\$\$/s', '/\$[^$\n]+\$/'], '', $content) ?? $content;

        $html = Str::markdown(mb_substr($content, 0, 5000), ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        $html = preg_replace('#<(h[1-6]|table|pre)\b.*?</\1>#s', ' ', $html) ?? $html;

        // Espacio entre bloques: sin él, «fin.</p><p>Inicio» quedaría pegado
        $text = html_entity_decode(strip_tags(preg_replace('#</(p|li|blockquote)>|<br\s*/?>#', ' ', $html) ?? $html), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * Longitud del texto (textLength) del idioma más completo del post; 0 si no tiene contenido.
     *
     * @param string|null $except Idioma que no se cuenta (se va a sustituir por un .md nuevo)
     */
    public function contentLength(Post $post, ?string $except = null): int
    {
        $disk = Storage::disk(self::DISK);
        $length = 0;

        foreach (config('app.available_locales') as $locale) {
            if ($locale === $except) {
                continue;
            }

            $content = $disk->get($this->contentPaths($post, $locale)['content']);

            if ($content !== null) {
                $length = max($length, $this->textLength($content));
            }
        }

        return $length;
    }

    /**
     * Markdown en bruto de cada idioma, tal como está en disco (null si no existe).
     * Para comparar versiones (Author::revisionState); para leer o editar, build() y source().
     *
     * @return array<string, string|null>
     */
    public function raw(Post $post): array
    {
        $disk = Storage::disk(self::DISK);
        $contents = [];

        foreach (config('app.available_locales') as $locale) {
            $contents[$locale] = $disk->get($this->contentPaths($post, $locale)['content']);
        }

        return $contents;
    }

    /** true si el post aún no tiene contenido en ningún idioma */
    public function isEmpty(Post $post): bool
    {
        return ! in_array(true, $this->locales($post), true);
    }

    /** Escribe un texto nuevo y guarda el que había en el historial */
    private function replaceContent(Post $post, string $locale, array $paths, string $content): void
    {
        $previous = Storage::disk(self::DISK)->get($paths['content']);

        $this->writeContent($paths, $content);

        if ($previous !== $content) {
            $this->history->keep($post, $locale, $previous);
        }
    }

    /** Contenido + índice regenerado (escritura atómica, ver write) */
    private function writeContent(array $paths, string $content): void
    {
        $this->write([
            $paths['content'] => $content,
            $paths['index']   => json_encode(
                $this->extract($content),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            ),
        ]);
    }

    /**
     * Resuelve las imágenes que no son de la web contra la galería del post (ver import).
     *
     * Una ruta del ordenador se compara por su nombre de archivo, ignorando la carpeta:
     * primero el nombre exacto (sin mayúsculas) y después la clave (slug del nombre sin extensión).
     * Así ![](img/Foto 1.png) encuentra la imagen subida como "Foto 1.png" (clave foto-1).
     *
     * @param bool $dropMissingKeys true: también se quitan las media:clave que no están en la galería
     * @param int  $removed         Suma las imágenes quitadas
     * @param array<string, string> $aliases Ver import. Un nombre que ya usa otra imagen de la galería es de esa
     */
    private function linkImages(string $content, Post $post, bool $dropMissingKeys, int &$removed = 0, array $aliases = []): string
    {
        $gallery = $post->getMedia('gallery');

        // nombre de archivo (minúsculas) o clave → clave. La última gana, igual que en resolveMedia
        $names = [];
        foreach ($gallery as $media) {
            $key = Str::slug($media->name);
            $names[mb_strtolower($media->file_name)] = $key;
            $names[$key] = $key;
        }

        $names += $aliases;
        $keys = $gallery->toBase()->map(fn($media) => Str::slug($media->name))->flip();

        return preg_replace_callback(self::IMAGE_ANY, function (array $m) use ($names, $keys, $aliases, $dropMissingKeys, &$removed) {
            $destination = ($m[2] ?? '') !== '' ? $m[2] : ($m[3] ?? '');
            $title = $m[4] ?? '';

            if ($this->isWebImage($destination)) {
                return $m[0];
            }

            if (str_starts_with($destination, 'media:')) {
                $key = substr($destination, 6);

                if (! $keys->has($key) && isset($aliases[$key])) {
                    return "![{$m[1]}](media:{$aliases[$key]}{$title})" . ($m[5] ?? '');
                }

                if (! $dropMissingKeys || $keys->has($key)) {
                    return $m[0];
                }

                $removed++;
                return '';
            }

            $key = $this->localImageKey($destination, $names);

            if ($key === null) {
                $removed++;
                return '';
            }

            return "![{$m[1]}](media:{$key}{$title})" . ($m[5] ?? '');
        }, $content) ?? throw new RuntimeException('No se pudieron leer las imágenes: ' . preg_last_error_msg());
    }

    /** http(s)://, //host o ruta del propio sitio (/IMG/…). Todo lo demás no se puede servir desde la web */
    private function isWebImage(string $destination): bool
    {
        return (bool) preg_match('#^(?:https?:)?//|^/(?!/)#i', $destination);
    }

    /**
     * Clave de la galería para una ruta del ordenador, o null.
     *
     * @param array<string, string> $names Ver linkImages
     */
    private function localImageKey(string $destination, array $names): ?string
    {
        // Sin ?query ni #fragmento; la carpeta puede venir con / o con \ (Windows)
        $path = preg_replace('/[?#].*$/', '', $destination) ?? $destination;
        $file = rawurldecode(Str::afterLast(str_replace('\\', '/', $path), '/'));

        if ($file === '') {
            return null;
        }

        return $names[mb_strtolower($file)]
            ?? $names[Str::slug(pathinfo($file, PATHINFO_FILENAME))]
            ?? null;
    }

    /** Rutas (content + index) de un idioma, existan o no, para cualquier tipo de post */
    private function contentPaths(Post $post, string $locale): array
    {
        [$content, $index] = $this->basePaths($post, $post->article_type);

        return $this->localePaths($content, $index, $locale);
    }

    /** Huella del archivo tal como está en disco */
    private function version(string $path): string
    {
        $content = Storage::disk(self::DISK)->get($path);

        return $content === null ? self::NEW_VERSION : hash('sha256', $content);
    }

    /**
     * Escribe todos los archivos en temporales y después los renombra: si falla una escritura
     * (p. ej. disco lleno), los originales quedan intactos.
     *
     * @param array<string, string> $files ruta => contenido
     */
    private function write(array $files): void
    {
        $disk = Storage::disk(self::DISK);

        foreach ($files as $path => $content) {
            if (! $disk->put("{$path}.tmp", $content)) {
                throw new RuntimeException("No se pudo escribir {$path}.tmp");
            }
        }

        foreach (array_keys($files) as $path) {
            if (! $disk->move("{$path}.tmp", $path)) {
                throw new RuntimeException("No se pudo reemplazar {$path}");
            }
        }
    }

    /**
     * Inverso de resolveMedia: cambia las URLs de imágenes de la mediateca por media:clave.
     *
     * Si la imagen no es de la galería del post, pasa a serlo: se asocia si estaba sin usar en la mediateca
     * o se copia (con sus créditos) si es de otro contenido, para no depender de la original. Las URLs externas no se tocan.
     */
    private function storeMedia(string $content, Post $post): string
    {
        $pattern = '/' . self::IMAGE_ALT . '\(<?([^\s<>()]+)>?' . self::IMAGE_TITLE . '\)/';

        if (preg_match_all($pattern, $content, $found) === false) {
            throw new RuntimeException('No se pudieron leer las imágenes: ' . preg_last_error_msg());
        }

        // url => id, solo las que tienen la forma .../{id}/{archivo} o .../{id}/conversions/{archivo} (rutas de Spatie)
        $ids = collect($found[2])->unique()
            ->mapWithKeys(fn(string $url) => [$url => $this->mediaIdFrom($url)])
            ->filter();

        $media = Media::findMany($ids->unique()->values())->keyBy('id');

        // url => clave. Una URL con esa forma que no es de la mediateca se queda como está
        $keys = $ids
            ->map(fn(int $id, string $url) => ($item = $media->get($id)) && $this->isUrlOf($url, $item)
                ? $this->galleryKey($item, $post)
                : null)
            ->filter();

        return preg_replace_callback(
            $pattern,
            fn($m) => $keys->has($m[2]) ? "![{$m[1]}](media:{$keys[$m[2]]}" . ($m[3] ?? '') . ')' : $m[0],
            $content
        ) ?? throw new RuntimeException('No se pudieron guardar las imágenes: ' . preg_last_error_msg());
    }

    private function mediaIdFrom(string $url): ?int
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && preg_match('#/(\d{1,18})/(?:conversions/)?[^/]+$#', $path, $m) ? (int) $m[1] : null;
    }

    /**
     * Compara ruta y, si la URL lo lleva, dominio. El editor puede codificar la ruta de otra forma.
     * Vale tanto la original como su recorte (Media::display_url).
     */
    private function isUrlOf(string $url, Media $media): bool
    {
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        $host = parse_url($url, PHP_URL_HOST);

        foreach (array_unique([$media->getUrl(), $media->display_url]) as $own) {
            if ($path === rawurldecode((string) parse_url($own, PHP_URL_PATH))
                && ($host === null || $host === parse_url($own, PHP_URL_HOST))) {
                return true;
            }
        }

        return false;
    }

    /** Clave de la imagen en la galería del post; la asocia o la copia si hace falta. null si no se puede copiar */
    private function galleryKey(Media $media, Post $post): ?string
    {
        $gallery = $post->getMedia('gallery');

        // La propia imagen o una copia hecha en un guardado anterior
        $own = $gallery->firstWhere('id', $media->id)
            ?? $gallery->first(fn(Media $m) => $m->getCustomProperty(Media::SOURCE) === $media->id);

        if (! $own) {
            // Si falta el archivo original se conserva la URL: no debe impedir guardar el texto.
            // Se comprueba antes: copy() no falla, crea una copia sin una imagen válida
            if (! Storage::disk($media->disk)->exists($media->getPathRelativeToRoot())) {
                return null;
            }

            if ($media->moveToGallery($post, $post->uniqueMediaKey($media->name))) {
                $post->load('media');

                return $media->name;
            }

            $own = rescue(fn() => $media->copy($post, 'gallery', fileAdderCallback: fn($file) => $file
                ->usingName($post->uniqueMediaKey($media->name))
                // El recorte es de cada post: la copia empieza con la imagen entera
                ->withCustomProperties([...Arr::except($media->custom_properties, [Media::CROP, ...Media::OWN_PROPERTIES]), Media::SOURCE => $media->id])));

            if (! $own) {
                return null;
            }

            $post->load('media');

            return $own->name;
        }

        $key = Str::slug($own->name);

        // resolveMedia usa la última imagen de cada clave: si la clave está vacía o es de otra, se cambia
        if ($key === '' || $gallery->last(fn(Media $m) => Str::slug($m->name) === $key)->id !== $own->id) {
            $key = $post->uniqueMediaKey($own->name);
            $own->update(['name' => $key]);
        }

        return $key;
    }

    /**
     * Sustituye ![alt](media:clave) por la URL pública de la imagen de la galería del post
     * (su recorte, si lo tiene).
     *
     * La resolución se hace en servidor: react-markdown vacía las URLs con protocolos
     * desconocidos (media:), así que el frontend no podría resolverlas.
     * La clave se compara con el slug del nombre (P-c-tatakau-shisho → p-c-tatakau-shisho).
     * Una sola consulta para todo el markdown; si falta la imagen, deja un aviso visible
     * o, con $keepMissing (editor), la referencia sin cambios.
     */
    private function resolveMedia(string $content, Post $post, bool $keepMissing = false): string
    {
        $gallery = $post->getMedia('gallery')->toBase()->keyBy(fn($m) => Str::slug($m->name));

        // Editor: una versión anterior puede citar imágenes que ya se soltaron del post. Al guardar vuelven (storeMedia)
        if ($keepMissing) {
            $gallery = Media::releasedFrom($post)->oldest('id')->get()->toBase()
                ->keyBy(fn(Media $m) => Str::slug($m->getCustomProperty(Media::RELEASED . '.key')))
                ->merge($gallery);
        }

        return preg_replace_callback(
            '/' . self::IMAGE_ALT . '\(media:([\w-]+)' . self::IMAGE_TITLE . '\)' . self::IMAGE_WIDTH . '/',
            fn($m) => match (true) {
                $gallery->has($m[2]) => "![{$m[1]}]({$gallery->get($m[2])->display_url}" . ($m[3] ?? '') . ')' . ($m[4] ?? ''),
                $keepMissing         => $m[0],
                default              => "**[imagen no encontrada: {$m[2]}]**",
            },
            $content
        ) ?? $content;
    }

    /**
     * Funcion para conter el numero de secciones
     */
    public function countSections(string $content): int
    {
        return preg_match_all('/^##[ \t]+\S/m', $content);
    }

    /**
     * Construye el índice jerárquico del markdown a partir de los encabezados
     * de nivel ## (mínimo) a ###### (máximo).
     *
     * Cada nodo: ['id' => '1.2.1', 'title' => '...', 'children' => [...]]
     * El id se calcula por posición. Se ignoran los encabezados dentro de
     * bloques de código (``` o ~~~). Si se salta un nivel, el nodo se cuelga
     * del último padre abierto.
     */
    public function extract(string $content): array
    {
        $index = [];

        /** Pila de padres abiertos: cada entrada ['level' => int, 'node' => &array] */
        $stack = [];
        $fence = null;

        foreach (preg_split('/\R/', $content) as $line) {

            if (preg_match('/^\s{0,3}(`{3,}|~{3,})/', $line, $f)) {
                if ($fence === null) {
                    $fence = $f[1][0];
                } elseif ($f[1][0] === $fence) {
                    $fence = null;
                }
                continue;
            }

            if ($fence !== null) {
                continue;
            }

            if (! preg_match('/^(#{2,6})[ \t]+(.+?)[ \t]*#*[ \t]*$/', $line, $m)) {
                continue;
            }

            $level = strlen($m[1]);
            $title = trim($m[2]);

            if ($title === '') {
                continue;
            }

            while ($stack && end($stack)['level'] >= $level) {
                array_pop($stack);
            }

            if ($stack) {
                $parent = &$stack[array_key_last($stack)]['node'];
                $id = $parent['id'] . '.' . (count($parent['children']) + 1);
                $parent['children'][] = ['id' => $id, 'title' => $title, 'children' => []];
                $node = &$parent['children'][array_key_last($parent['children'])];
                unset($parent);
            } else {
                $id = (string) (count($index) + 1);
                $index[] = ['id' => $id, 'title' => $title, 'children' => []];
                $node = &$index[array_key_last($index)];
            }

            $stack[] = ['level' => $level, 'node' => &$node];
            unset($node);
        }

        return $index;
    }



    /**
     * Resuelve las rutas (content + index) según el tipo del post.
     *
     * - Contenido del sitio (community, legality): estricto, debe existir
     *   en el idioma activo.
     * - Artículos y políticas: si no existe en el idioma activo se muestra
     *   en castellano.
     *
     * @return array{content: string, index: string}
     */
    /**
     * Los article y las políticas (creadas desde el backoffice) recurren a otro idioma si falta el activo;
     * el resto del contenido del sitio (community, legality) debe existir en todos (strict).
     */
    private function resolvePaths(Post $post, ?ArticleType $article): array
    {
        [$content, $index] = $this->basePaths($post, $article);

        return $this->localized($content, $index, strict: ! in_array($post->type, [PostType::Article, PostType::Policy], true));
    }

    /**
     * Rutas sin extensión ni sufijo de idioma: [content, index]
     *
     * @return array{0: string, 1: string}
     */
    private function basePaths(Post $post, ?ArticleType $article): array
    {
        if ($post->type === PostType::Article) {
            $base = $this->articleBase(
                $post,
                $article ?? throw new InvalidArgumentException('Un post de tipo article requiere ArticleType')
            );

            return [$base . 'content', $base . 'index'];
        }

        return match ($post->type) {
            PostType::Community => ["{$post->code}/Mizumeblog", "{$post->code}/Mizumeblog"],
            PostType::Legality  => ["legality/{$post->code}/content", "legality/{$post->code}/index"],
            PostType::Policy    => ["policies/{$post->code}/content", "policies/{$post->code}/index"],
        };
    }

    /**
     * Carpeta de un artículo: work → blog/{uuid}/{code}/ · author → authors/{code}/
     */
    private function articleBase(Post $post, ArticleType $article): string
    {
        $post->loadMissing('user');

        return match ($article) {
            ArticleType::Work   => $post->user->path($post->code),
            ArticleType::Author => "authors/{$post->code}/",
        };
    }

    /**
     * Rutas en un idioma concreto, existan o no.
     * es → content.md / index.json · en → content_en.md / index_en.json
     *
     * @return array{content: string, index: string}
     */
    private function localePaths(string $content, string $index, string $locale): array
    {
        $suffix = $locale === self::DEFAULT_LOCALE ? '' : "_{$locale}";

        return [
            'content' => "{$content}{$suffix}.md",
            'index'   => "{$index}{$suffix}.json",
        ];
    }

    /**
     * Rutas del idioma activo a partir de rutas sin extensión ni sufijo (ver localePaths).
     *
     * @param bool $strict true: falla si no existe en el idioma activo ·
     *                     false: recurre al primer otro idioma que exista (en cualquier sentido)
     * @throws RuntimeException si $strict y falta el archivo del idioma activo
     */
    private function localized(string $content, string $index, bool $strict): array
    {
        $locale = app()->getLocale();

        $paths = $this->localePaths($content, $index, $locale);

        if (Storage::disk(self::DISK)->exists($paths['content'])) {
            return $paths;
        }

        if ($strict) {
            throw new RuntimeException("Falta el contenido del sitio en '{$locale}': {$paths['content']}");
        }

        // Sin ningún archivo: rutas del idioma base (read() devuelve vacío)
        return $this->localePaths($content, $index, $this->existingLocale($content, $index) ?? self::DEFAULT_LOCALE);
    }

    /**
     * Primer idioma con archivo: $first (por defecto el activo) y, después, el resto en el orden
     * de app.available_locales. null si no hay contenido en ningún idioma.
     */
    private function existingLocale(string $content, string $index, ?string $first = null): ?string
    {
        $disk = Storage::disk(self::DISK);

        $candidates = array_unique([$first ?? app()->getLocale(), ...config('app.available_locales')]);

        foreach ($candidates as $locale) {
            if ($disk->exists($this->localePaths($content, $index, $locale)['content'])) {
                return $locale;
            }
        }

        return null;
    }

    /**
     * Lee markdown e índice del disco; si no existen devuelve vacío
     * @return array{0: string, 1: array}
     */
    private function read(array $paths): array
    {
        $disk = Storage::disk(self::DISK);

        $content = $disk->get($paths['content']) ?? '';
        $index   = json_decode($disk->get($paths['index']) ?? '[]', true) ?? [];

        return [$content, $index];
    }
}
