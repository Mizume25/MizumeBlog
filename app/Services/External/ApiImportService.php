<?php

namespace App\Services\External;

use App\DTO\Imported\ImportedAuthor;
use App\DTO\Imported\ImportedWork;
use App\Enums\ExternalSource;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Models\Author;
use App\Models\ExternalReference;
use App\Models\Media;
use App\Models\Tag;
use App\Models\Work;
use App\Rules\SafeImage;
use App\Services\RevisionService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Alta de una obra de cualquier API (Hardcover, AniList, VNDB): solo conoce ImportedWork.
 *
 * - preview(): lo que verá el editor antes de confirmar. Qué autores y etiquetas ya existen y cuáles se crearán.
 * - import():  crea autores, etiquetas y obra en una transacción, con un solo ticket (RevisionService::import).
 *
 * Los textos se guardan en inglés, tal como llegan. El español lo escribe el editor después; la excepción es
 * el título, si la fuente trae el oficial en español (ImportedWork::$titleEs) o el editor elige uno de los alternativos.
 */
class ApiImportService
{
    private const string LOCALE = 'en';

    /** Mismos límites que la portada del formulario (ValidatesWorkForm: jpg, png, webp, 5 MB) */
    private const int COVER_MAX_BYTES = 5 * 1024 * 1024;
    private const array COVER_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private RevisionService $revisions) {}

    /** Datos para el paso de confirmación. Sin escribir nada en la base de datos */
    public function preview(ImportedWork $imported): array
    {
        return [
            ...$imported->toArray(),
            'authors'    => array_map(fn(ImportedAuthor $author) => [
                ...$author->toArray(),
                'existing' => $this->existingAuthor($author, ExternalSource::fromName($imported->source))?->only(['id', 'slug', 'display_name']),
            ], $imported->authors),
            'tags'       => array_map(fn(string $name) => [
                'name'     => $name,
                'existing' => $this->existingTag($name)?->only(['id', 'name']),
            ], $imported->tags),
            'duplicates' => $this->duplicates($imported->title, $imported->synonyms, $imported->medium),
            // Ya importada: no se puede volver a añadir (también si está en la papelera)
            'imported'   => $this->importedWork($imported),
        ];
    }

    /** La obra que ya se importó de este mismo libro, o null */
    public function importedWork(ImportedWork $imported): ?array
    {
        $work = ExternalReference::of(ExternalSource::fromName($imported->source), $imported->externalId, Work::class)
            ->first()?->referenceable;

        return $work ? [
            'id'      => $work->id,
            'slug'    => $work->slug,
            'title'   => $work->title,
            'trashed' => $work->trashed(),
        ] : null;
    }

    /** Obras parecidas, también de la papelera (Work::possibleDuplicates). Con $medium, solo las comparables */
    public function duplicates(string $title, array $synonyms = [], ?WorkMedium $medium = null): array
    {
        return Work::possibleDuplicates($title, null, $synonyms, $medium)
            ->limit(5)
            ->get()
            ->map(fn(Work $work) => [
                'id'      => $work->id,
                'slug'    => $work->slug,
                'title'   => $work->title,
                'trashed' => $work->trashed(),
            ])
            ->all();
    }

    /**
     * Crea la obra. Reutiliza los autores y etiquetas que ya existen; los demás se crean en inglés.
     * Categoría y medio los confirma el editor: el tipo de la fuente solo los propone.
     *
     * $coverHosts: servidores de los que se puede copiar la portada. Vacío = no se copia (la fuente no lo permite).
     * Se descarga ANTES de la transacción y entra en el mismo ticket que la obra. Si falla, la obra se crea sin ella.
     *
     * $titleEs y $abbreviation: los que elige el editor entre los títulos alternativos (ImportExternalWork).
     */
    public function import(ImportedWork $imported, WorkCategory $category, WorkMedium $medium, array $coverHosts = [], ?string $titleEs = null, ?string $abbreviation = null): Work
    {
        $cover = $this->downloadCover($imported->cover, $coverHosts);

        try {
            return $this->create($imported, $category, $medium, $cover, $titleEs ?? $imported->titleEs, $abbreviation);
        } finally {
            // addMedia() mueve el archivo; si la transacción falla antes, queda aquí y se borra
            if ($cover && is_file($cover['path'])) {
                @unlink($cover['path']);
            }
        }
    }

    /** @param array{path: string, extension: string}|null $cover */
    private function create(ImportedWork $imported, WorkCategory $category, WorkMedium $medium, ?array $cover, ?string $titleEs, ?string $abbreviation): Work
    {
        $source = ExternalSource::fromName($imported->source);

        return $this->revisions->import(function (Work $work) use ($imported, $category, $medium, $cover, $source, $titleEs, $abbreviation) {
            $authors = array_map(
                fn(ImportedAuthor $author) => $this->existingAuthor($author, $source) ?? $this->createAuthor($author),
                $imported->authors,
            );

            $tags = array_map(fn(string $name) => Tag::findOrCreateNormalized($name, self::LOCALE), $imported->tags);

            $work->setTranslation('title', self::LOCALE, $imported->title);

            if ($titleEs !== null) {
                $work->setTranslation('title', 'es', $titleEs);
            }

            // Sin sinopsis: vacía, no NULL (works.sinopsi no lo admite; igual que el formulario)
            $work->replaceTranslations('sinopsi', $imported->sinopsi !== null ? [self::LOCALE => $imported->sinopsi] : []);

            $work->fill([
                'is_adult'     => $imported->isAdult,
                'category'     => $category,
                'medium'       => $medium,
                'publish_date' => $imported->publishDate,
                'abbreviation' => $abbreviation,
                // Los repetidos y los iguales al título los quita Work al guardar
                'synonyms'     => $imported->synonyms,
                // Los que no son del medio elegido los quita Work al guardar (WorkDetails::clean)
                'details'      => $imported->details,
                'links'        => $imported->links,
            ])->save();

            $work->authors()->sync(array_unique(array_map(fn(Author $author) => $author->id, $authors)));
            $work->tags()->sync(array_unique(array_map(fn(Tag $tag) => $tag->id, $tags)));

            // Referencias: la de la obra es única (source + id); si otro editor la importó a la vez, falla aquí
            // y la transacción entera se deshace (ExternalWorkController lo convierte en un error del formulario)
            $this->reference($work, $source, $imported->externalId, $imported->url, $imported->sinopsi !== null ? ['sinopsi.en'] : [], $imported->cover);

            foreach ($imported->authors as $i => $data) {
                $author = $authors[$i];

                // Una persona de la fuente, un autor: si ya está enlazada (aunque sea a uno de la papelera), no se repite
                if (! ExternalReference::of($source, $data->externalId, Author::class)->exists()) {
                    // Solo se bloquea el texto que llegó de la fuente: un autor reutilizado conserva el suyo
                    $locked = $author->wasRecentlyCreated && $data->description !== null ? ['description.en'] : [];
                    $this->reference($author, $source, $data->externalId, null, $locked);
                }
            }

            // La imagen, al final: sus archivos no se deshacen si la transacción falla (RevisionService::record)
            if ($cover) {
                $work->addMedia($cover['path'])
                    ->usingFileName('cover.' . $cover['extension'])
                    // Crédito a la fuente, con enlace a su ficha (Media::credit)
                    ->withCustomProperties([
                        ...Media::creditProperties($imported->source, $imported->url),
                        // Marca fija para poder retirarlas todas (php artisan covers:withdraw)
                        Media::IMPORTED_FROM => strtolower($imported->source),
                    ])
                    ->toMediaCollection('cover');
            }

            // Solo lo creado ahora: lo reutilizado conserva su estado y sus tickets
            return array_values(array_filter([...$authors, ...$tags], fn($entity) => $entity->wasRecentlyCreated));
        });
    }

    /**
     * Copia de la portada en un archivo temporal, o null. Solo https, solo de los servidores permitidos,
     * sin redirecciones, y solo si de verdad es una imagen jpg, png o webp de 5 MB como mucho.
     *
     * @return array{path: string, extension: string}|null
     */
    private function downloadCover(?string $url, array $hosts): ?array
    {
        if ($url === null || $hosts === []
            || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || ! in_array(parse_url($url, PHP_URL_HOST), $hosts, true)) {
            return null;
        }

        try {
            $response = Http::timeout(10)->connectTimeout(3)->withOptions(['allow_redirects' => false])->get($url);
            $body = $response->body();

            if (! $response->successful() || $body === '' || strlen($body) > self::COVER_MAX_BYTES) {
                throw new \RuntimeException("Respuesta no válida (HTTP {$response->status()}, " . strlen($body) . ' bytes)');
            }

            // El tipo se mira en el contenido, no en la cabecera ni en la extensión
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);

            if (! isset(self::COVER_TYPES[$mime]) || ! SafeImage::accepts($body)) {
                throw new \RuntimeException("No es una imagen admitida ({$mime})");
            }

            $path = tempnam(sys_get_temp_dir(), 'cover');
            file_put_contents($path, $body);

            return ['path' => $path, 'extension' => self::COVER_TYPES[$mime]];
        } catch (Throwable $e) {
            Log::warning('No se pudo copiar la portada importada; la obra se crea sin ella.', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Primero, el autor ya enlazado a esa persona de la fuente; si no, el mismo slug (Author::possibleDuplicates).
     * Los de la papelera no se reutilizan.
     */
    private function existingAuthor(ImportedAuthor $author, ExternalSource $source): ?Author
    {
        $linked = ExternalReference::of($source, $author->externalId, Author::class)->first()?->referenceable;

        if ($linked && ! $linked->trashed()) {
            return $linked;
        }

        foreach (array_filter([$author->fullName(), $author->alternativeName]) as $name) {
            if ($found = Author::possibleDuplicates($name, null, null)->withoutTrashed()->first()) {
                return $found;
            }
        }

        return null;
    }

    private function reference(Work|Author $entity, ExternalSource $source, string $externalId, ?string $url, array $locked, ?string $cover = null): void
    {
        $entity->externalReferences()->create([
            'source'        => $source,
            'external_id'   => $externalId,
            'url'           => $url,
            'cover_url'     => $cover,
            'locked_fields' => $locked,
            'user_id'       => auth()->id(),
        ]);
    }

    /** Misma etiqueta en cualquier idioma, sin mayúsculas ni tildes (como Tag::findOrCreateNormalized) */
    private function existingTag(string $name): ?Tag
    {
        return Tag::whereTranslationIs('name', $name)->first();
    }

    private function createAuthor(ImportedAuthor $author): Author
    {
        $model = new Author([
            'name'       => $author->name,
            'last_name'  => $author->lastName,
            'birth_year' => $author->birthYear,
        ]);

        // Sin biografía: vacía, no NULL (authors.description no lo admite; igual que el formulario)
        $model->replaceTranslations('description', $author->description !== null ? [self::LOCALE => $author->description] : []);

        $model->save();

        return $model;
    }
}
