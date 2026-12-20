<?php

namespace App\Models;

use App\Enums\ExternalSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Una obra o autor importado y su ficha en la fuente.
 *
 * @property ExternalSource $source
 * @property string $external_id
 * @property string|null $url
 * @property string|null $cover_url
 * @property string[] $locked_fields Textos importados que solo cambia un administrador: ["sinopsi.en"]
 */
class ExternalReference extends Model
{
    protected $fillable = [
        'source',
        'external_id',
        'url',
        'cover_url',
        'locked_fields',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'source'        => ExternalSource::class,
            'locked_fields' => 'array',
        ];
    }

    /** La obra o el autor de MizumeBlog, también en la papelera */
    public function referenceable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /** Portada en el servidor de la fuente, si es de las que se enlazan sin copiar (AniList). Se usa si la obra no tiene una propia */
    public function linkedCover(): ?string
    {
        return $this->source->linksCovers() ? $this->cover_url : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** La ficha de esa fuente para ese tipo (work, author): ExternalReference::of(Hardcover, '312460', Work::class) */
    public function scopeOf(Builder $query, ExternalSource $source, string $externalId, string $type): Builder
    {
        return $query->where('source', $source)
            ->where('external_id', $externalId)
            ->where('referenceable_type', (new $type)->getMorphClass());
    }
}
