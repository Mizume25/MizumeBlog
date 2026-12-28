<?php

namespace App\Models;

use App\Enums\MediaType;
use App\Enums\RevisionAction;
use App\Models\Contracts\Moderated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Image;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * Media del proyecto (config media-library.media_model).
 *
 * Créditos del artista: cada imagen guarda los suyos en custom_properties, sin columnas nuevas:
 *   custom_properties.credit = { "artist": "Nombre", "social": "@usuario o https://..." }
 *
 * - social es texto libre: hay demasiadas redes de artistas para modelarlas.
 * - Al reutilizar una imagen ($media->copy(...)) los créditos viajan con ella.
 * - En JSON sale como `credit` (null si la imagen no tiene artista).
 *
 * Texto alternativo (opcional, por idioma), también en custom_properties:
 *   custom_properties.alt = { "es": "...", "en": "..." }
 *
 * Recorte (opcional, galería de un post). No destructivo: la original no se toca, la versión recortada
 * es la conversión 'crop' (Post::registerMediaConversions) y se sirve con `display_url`:
 *   custom_properties.crop = { x, y, width, height (% de la imagen), px: { x, y, width, height } }
 *
 * Moderación: solo portadas y fotos de autor (RevisionService). Las galerías son de su post.
 *   custom_properties.moderated = false → sin moderar. Sin la clave = moderada. En JSON sale como `moderated`.
 */
class Media extends BaseMedia implements Moderated
{
    /** Claves dentro de custom_properties */
    public const CREDIT = 'credit';
    public const ALT = 'alt';
    /** Id de la imagen de la que se copió (al usar en un post una imagen de la mediateca) */
    public const SOURCE = 'source_id';
    /** Dueño y nombre que tenía en la mediateca antes de usarse en un post: { user, name } */
    public const LIBRARY = 'library';
    /** Post del que salió por no aparecer en su contenido: { post, key }. Permite recuperarla con una versión anterior */
    public const RELEASED = 'released';
    /** Suelta en la mediateca, pero de una obra para adultos */
    public const ADULT = 'adult';
    /** Lo que solo vale para esta imagen: no viaja a sus copias */
    public const OWN_PROPERTIES = [self::LIBRARY, self::RELEASED, self::ADULT];
    /** También es el nombre de la conversión */
    public const CROP = 'crop';
    public const MODERATED = 'moderated';
    /** Fuente de la que se copió al importar una obra ('hardcover'). Ningún formulario la cambia: sirve para retirarlas todas */
    public const IMPORTED_FROM = 'imported_from';
    /**
     * Sustituto de una portada retirada: { source: 'hardcover', at: fecha }. Es la tortuga invisible (PLACEHOLDER):
     * la obra no se queda sin portada y se sabe por qué la tiene. Un editor puede subir otra encima.
     */
    public const REPLACED = 'replaced';
    /** Imagen del sustituto, dentro de public/ */
    public const PLACEHOLDER = 'Icons/turtle/missing.png';

    private const ARTIST_MAX = 120;
    private const SOCIAL_MAX = 255;

    protected $appends = ['original_url', 'preview_url', 'credit', 'moderated'];

    // --- Importadas de una API ---

    /**
     * Portadas copiadas de una fuente externa al importar obras. Por la marca IMPORTED_FROM o, en las copiadas
     * antes de existir la marca, por el enlace del crédito a la fuente (que un editor sí puede cambiar).
     */
    public function scopeImportedFrom(Builder $query, string $source, string $creditUrlPrefix): Builder
    {
        return $query->where(function (Builder $q) use ($source, $creditUrlPrefix) {
            $q->where('custom_properties->' . self::IMPORTED_FROM, $source)
                ->orWhere('custom_properties->' . self::CREDIT . '->social', 'like', addcslashes($creditUrlPrefix, '%_\\') . '%');
        });
    }

    /** Sustitutos (tortuga invisible) de las portadas retiradas de una fuente */
    public function scopeReplacedFrom(Builder $query, string $source): Builder
    {
        return $query->where('custom_properties->' . self::REPLACED . '->source', $source);
    }

    public function isPlaceholder(): bool
    {
        return $this->hasCustomProperty(self::REPLACED);
    }

    /** Un sustituto enseña la tortuga de public/, no su copia: si esa imagen se borra, sale smile.png (ruta «turtle») */
    public function getUrl(string $conversionName = ''): string
    {
        return $this->isPlaceholder() ? asset(self::PLACEHOLDER) : parent::getUrl($conversionName);
    }

    // --- Créditos ---

    /**
     * { artist, social, social_url } o null si no hay artista.
     * social_url solo se rellena si social es una URL http(s): nunca enlazar el texto libre
     * directamente (evita href="javascript:...").
     */
    protected function credit(): Attribute
    {
        return Attribute::get(function (): ?array {
            $artist = $this->getCustomProperty(self::CREDIT . '.artist');

            if (blank($artist)) {
                return null;
            }

            $social = $this->getCustomProperty(self::CREDIT . '.social');

            return [
                'artist'     => $artist,
                'social'     => $social,
                'social_url' => self::safeUrl($social),
            ];
        });
    }

    public function hasCredit(): bool
    {
        return filled($this->getCustomProperty(self::CREDIT . '.artist'));
    }

    /** Asigna los créditos (hay que llamar a save() después). Sin artista, los borra. */
    public function setCredit(?string $artist, ?string $social = null): self
    {
        $artist = self::clean($artist, self::ARTIST_MAX);

        if ($artist === null) {
            return $this->forgetCustomProperty(self::CREDIT);
        }

        return $this->setCustomProperty(self::CREDIT, [
            'artist' => $artist,
            'social' => self::clean($social, self::SOCIAL_MAX),
        ]);
    }

    public function forgetCredit(): self
    {
        return $this->forgetCustomProperty(self::CREDIT);
    }

    /**
     * Para encadenar al subir: $post->addMedia($file)->withCustomProperties(Media::creditProperties($artist, $social))
     */
    public static function creditProperties(?string $artist, ?string $social = null): array
    {
        $artist = self::clean($artist, self::ARTIST_MAX);

        return $artist === null ? [] : [
            self::CREDIT => ['artist' => $artist, 'social' => self::clean($social, self::SOCIAL_MAX)],
        ];
    }

    /** Texto alternativo para withCustomProperties(): solo los idiomas con texto. */
    public static function altProperties(?array $alt): array
    {
        $alt = array_filter($alt ?? [], fn($text) => filled($text));

        return $alt === [] ? [] : [self::ALT => $alt];
    }

    /** Reglas de validación del formulario de subida/edición (campos credit.artist y credit.social). */
    public static function creditRules(): array
    {
        return [
            'credit'        => ['nullable', 'array'],
            'credit.artist' => ['nullable', 'string', 'max:' . self::ARTIST_MAX],
            // Opcional aunque haya artista; sin artista se ignora (setCredit / creditProperties)
            'credit.social' => ['nullable', 'string', 'max:' . self::SOCIAL_MAX],
        ];
    }

    // --- Recorte ---

    /** { x, y, width, height } en % de la imagen original, o null si no está recortada */
    protected function crop(): Attribute
    {
        return Attribute::get(function (): ?array {
            $crop = $this->getCustomProperty(self::CROP);

            return $crop ? Arr::only($crop, ['x', 'y', 'width', 'height']) : null;
        });
    }

    /** Lo que ve el lector: el recorte o, si no hay, la original */
    protected function displayUrl(): Attribute
    {
        return Attribute::get(fn(): string => $this->crop && $this->hasGeneratedConversion(self::CROP)
            // El archivo se llama igual en cada recorte: la versión evita que el navegador use el anterior
            ? $this->getUrl(self::CROP) . '?v=' . substr(md5(json_encode($this->crop)), 0, 8)
            : $this->getUrl());
    }

    /**
     * Recorta la imagen (o quita el recorte) y guarda. Solo hace trabajo si el área cambia.
     *
     * @param array{x: mixed, y: mixed, width: mixed, height: mixed}|null $area En % de la original; null = entera
     */
    public function applyCrop(?array $area): self
    {
        $area = self::cleanArea($area);

        if ($area === $this->crop && ($area === null || $this->hasGeneratedConversion(self::CROP))) {
            return $this;
        }

        if ($area === null) {
            return $this->removeCrop();
        }

        // Se lee como lo hará la conversión: ya girada según su EXIF, igual que la muestra el navegador
        $image = Image::useImageDriver(config('media-library.image_driver'))->loadFile($this->getPath());
        [$width, $height] = [$image->getWidth(), $image->getHeight()];

        $x = min((int) round($area['x'] / 100 * $width), $width - 1);
        $y = min((int) round($area['y'] / 100 * $height), $height - 1);

        $this->setCustomProperty(self::CROP, [
            ...$area,
            'px' => [
                'x'      => $x,
                'y'      => $y,
                'width'  => min(max((int) round($area['width'] / 100 * $width), 1), $width - $x),
                'height' => min(max((int) round($area['height'] / 100 * $height), 1), $height - $y),
            ],
        ])->save();

        app(FileManipulator::class)->createDerivedFiles($this, [self::CROP]);

        return $this;
    }

    private function removeCrop(): self
    {
        // La ruta se pide antes: sin el área, la conversión deja de estar registrada
        if ($this->hasGeneratedConversion(self::CROP)) {
            Storage::disk($this->conversions_disk ?: $this->disk)->delete($this->getPathRelativeToRoot(self::CROP));
        }

        $this->generated_conversions = Arr::except($this->generated_conversions ?? [], self::CROP);
        $this->forgetCustomProperty(self::CROP)->save();

        return $this;
    }

    /** Dentro de la imagen y con 2 decimales. null si es la imagen entera */
    private static function cleanArea(?array $area): ?array
    {
        if ($area === null) {
            return null;
        }

        $x = min(max((float) $area['x'], 0), 99);
        $y = min(max((float) $area['y'], 0), 99);

        $area = array_map(fn(float $value) => round($value, 2), [
            'x'      => $x,
            'y'      => $y,
            'width'  => min(max((float) $area['width'], 1), 100 - $x),
            'height' => min(max((float) $area['height'], 1), 100 - $y),
        ]);

        return $area['width'] > 99.5 && $area['height'] > 99.5 ? null : $area;
    }

    // --- Mediateca ---

    /** Días que se conserva una imagen de la mediateca que nadie usa (routes/console.php) */
    public const UNUSED_DAYS = 30;

    /** Sin usar y sin cambios desde hace UNUSED_DAYS. Con una reclamación abierta se conserva: es su prueba */
    public function scopeUnused(Builder $query): Builder
    {
        return $query->onCollection(MediaType::Library)
            ->where('updated_at', '<=', now()->subDays(self::UNUSED_DAYS))
            ->whereDoesntHave('claims', fn(Builder $claims) => $claims->open());
    }

    /**
     * Asocia al post una imagen suelta de la mediateca: pasa a su galería con la misma id y el mismo archivo.
     *
     * @return bool false si ya es de otro contenido (también si otro post se adelantó): entonces se copia
     */
    public function moveToGallery(Post $post, string $key): bool
    {
        $library = ['user' => $this->model_id, 'name' => $this->name];

        $moved = static::whereKey($this->id)->onCollection(MediaType::Library)->update([
            'model_type'      => $post->getMorphClass(),
            'model_id'        => $post->id,
            'collection_name' => MediaType::Gallery->value,
            'name'            => $key,
            'order_column'    => (int) $post->media()->max('order_column') + 1,
        ]) === 1;

        if ($moved) {
            $this->refresh()->setRelation('model', $post);
            $this->custom_properties = [...Arr::except($this->custom_properties, self::OWN_PROPERTIES), self::LIBRARY => $library];
            $this->save();
        }

        return $moved;
    }

    /**
     * Inverso de moveToGallery: deja de ser del post y vuelve a la mediateca, con la misma id y el mismo archivo.
     * Si vino de allí, a nombre de quien la subió; si no, de $owner.
     */
    public function moveToLibrary(Post $post, User $owner): void
    {
        $library = $this->getCustomProperty(self::LIBRARY);
        $owner = User::find($library['user'] ?? null) ?? $owner;

        $this->custom_properties = [
            ...Arr::except($this->custom_properties, self::OWN_PROPERTIES),
            self::RELEASED => ['post' => $post->id, 'key' => $this->name],
            ...($post->isAdult() ? [self::ADULT => true] : []),
        ];
        $this->model_type = $owner->getMorphClass();
        $this->model_id = $owner->id;
        $this->collection_name = MediaType::Library->value;
        $this->name = $library['name'] ?? $this->name;
        $this->save();
        $this->unsetRelation('model');
    }

    /** Imágenes sueltas que eran de este post (moveToLibrary) */
    public function scopeReleasedFrom(Builder $query, Post $post): Builder
    {
        return $query->onCollection(MediaType::Library)->where('custom_properties->' . self::RELEASED . '->post', $post->id);
    }

    // --- Revisión (RevisionService) ---

    /** Portada o foto de autor: parte de una ficha de la comunidad */
    public function belongsToEntity(): bool
    {
        return in_array($this->collection_name, [MediaType::Cover->value, MediaType::Profile->value], true);
    }

    protected function moderated(): Attribute
    {
        return Attribute::get(fn(): bool => $this->isVerified());
    }

    public function isVerified(): bool
    {
        return ! $this->belongsToEntity() || $this->getCustomProperty(self::MODERATED, true) !== false;
    }

    public function markAsVerified(): bool
    {
        return $this->forgetCustomProperty(self::MODERATED)->save();
    }

    public function markAsPending(): bool
    {
        return $this->setCustomProperty(self::MODERATED, false)->save();
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(EntityRevision::class, 'revisable')->latest('id');
    }

    public function revisionState(): array
    {
        return [
            'name'          => $this->name,
            'alt.es'        => $this->getCustomProperty(self::ALT . '.es'),
            'alt.en'        => $this->getCustomProperty(self::ALT . '.en'),
            'credit.artist' => $this->getCustomProperty(self::CREDIT . '.artist'),
            'credit.social' => $this->getCustomProperty(self::CREDIT . '.social'),
        ];
    }

    public function revisionImage(): ?string
    {
        return null;
    }

    public function revisionName(): string
    {
        return $this->name;
    }

    // --- Helpers ---

    private static function clean(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private static function safeUrl(?string $value): ?string
    {
        if ($value === null || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        return in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true) ? $value : null;
    }

    /**
     * Funciones de filtrado
     */

    public function scopeOnCollection(Builder $query, MediaType $type)
    {
        return $query->where('collection_name', $type);
    }

    public function scopeSearchName(Builder $query, string $term): Builder
    {
        return $query->where('name', 'like', '%' . addcslashes($term, '%_\\') . '%');
    }

    /** El JSON usa utf8mb4_bin: sin COLLATE distinguiría mayúsculas y tildes (SQL de MariaDB/MySQL). */
    public function scopeSearchArtist(Builder $query, string $term): Builder
    {
        return $query->whereRaw(
            "JSON_UNQUOTE(JSON_EXTRACT(custom_properties, '$.credit.artist')) COLLATE utf8mb4_unicode_ci LIKE ?",
            ['%' . addcslashes($term, '%_\\') . '%']
        );
    }

    /** Portada de la obra + galerías de sus posts. No incluye las fotos de sus autores. */
    /**
     * Sin las imágenes de obras para adultos (portadas, galerías de sus posts, fotos de sus autores)
     * si $viewer no puede verlas. Las demás (biblioteca, usuarios, series) no cambian.
     */
    public function scopeVisibleTo(Builder $query, ?User $viewer): Builder
    {
        if (User::canSeeAdult($viewer)) {
            return $query;
        }

        $models = [Work::class, Post::class, Author::class];

        return $query->whereNull('custom_properties->' . self::ADULT)->where(fn(Builder $q) => $q
            ->whereNotIn('model_type', array_map(fn(string $model) => (new $model)->getMorphClass(), $models))
            ->orWhereHasMorph('model', $models, fn(Builder $m) => $m->visibleTo($viewer)));
    }

    public function scopeOfWork(Builder $query, int $workId): Builder
    {
        return $query->whereHasMorph(
            'model',
            [Work::class, Post::class],
            fn(Builder $q, string $type) => $type === Work::class
                ? $q->whereKey($workId)
                : $q->where('work_id', $workId)
        );
    }

    /**
     * Reclamaciones que incluyen esta imagen. Mientras haya una abierta no se puede borrar (MediaPolicy);
     * resuelta, sí: la fila de claims_media se queda con media_id = null y su `snapshot`.
     */
    public function claims(): BelongsToMany
    {
        return $this->belongsToMany(Claim::class, 'claims_media', 'media_id', 'claims_id')->withTimestamps();
    }

    /** Reportes que incluyen esta imagen (reports_media, mismo funcionamiento que claims_media) */
    public function reports(): BelongsToMany
    {
        return $this->belongsToMany(Report::class, 'reports_media')->withTimestamps();
    }

    // --- Copia para la auditoría ---

    /** Tablas que conservan la fila al borrar la imagen (FK nullOnDelete) */
    private const AUDIT_PIVOTS = ['claims_media', 'reports_media'];

    /** Lo que se conserva de una imagen borrada: suficiente para saber cuál era y de quién */
    public function snapshot(): array
    {
        return [
            'name'            => $this->name,
            'collection_name' => $this->collection_name,
            'credit'          => $this->credit,
            'deleted_at'      => now()->format('Y-m-d H:i'),
        ];
    }

    /**
     * Imágenes ya borradas de una claim o un reporte: sus snapshots.
     *
     * @param  'claims_media'|'reports_media'  $pivot
     * @return array<int, array<string, mixed>>
     */
    public static function removedFrom(string $pivot, string $ownerKey, int $ownerId): array
    {
        return DB::table($pivot)
            ->where($ownerKey, $ownerId)
            ->whereNull('media_id')
            ->orderBy('id')
            ->pluck('snapshot')
            ->map(fn(?string $json) => json_decode($json ?? '{}', true) ?: ['name' => null])
            ->values()
            ->all();
    }

    protected static function booted(): void
    {
        // Antes de que la FK ponga media_id a null: se guarda la copia en cada claim / reporte que la incluye
        static::deleting(function (Media $media) {
            $snapshot = json_encode($media->snapshot(), JSON_UNESCAPED_UNICODE);

            foreach (self::AUDIT_PIVOTS as $pivot) {
                DB::table($pivot)->where('media_id', $media->id)->update(['snapshot' => $snapshot]);
            }
        });

        // Sin imagen ya no hay nada que revisar en sus cambios anteriores. El ticket del borrado, si lo hay, sigue
        static::deleted(function (Media $media) {
            if ($media->belongsToEntity()) {
                $media->revisions()->pending()->where('action', '!=', RevisionAction::Delete)->delete();
                EntityRevision::forgetPendingCount();
            }
        });
    }
}
