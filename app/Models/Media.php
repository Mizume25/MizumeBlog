<?php

namespace App\Models;

use App\Enums\MediaType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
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
 */
class Media extends BaseMedia
{
    /** Claves dentro de custom_properties */
    public const CREDIT = 'credit';
    public const ALT = 'alt';
    /** Id de la imagen de la que se copió (al usar en un post una imagen de la mediateca) */
    public const SOURCE = 'source_id';

    private const ARTIST_MAX = 120;
    private const SOCIAL_MAX = 255;

    protected $appends = ['original_url', 'preview_url', 'credit'];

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
    }
}
