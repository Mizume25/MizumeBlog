<?php

namespace App\Models;

use App\Models\Concerns\HasEntityStatus;
use App\Models\Concerns\HasLocalizedTranslations;
use App\Models\Concerns\Revisionable;
use App\Models\Contracts\Moderated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tag de las obras: ficha neutra de bajo riesgo.
 * El aviso «sin moderar» solo se enseña en su gestión del taller: en público es una palabra suelta.
 */
class Tag extends Model implements Moderated
{
    use HasFactory;
    use SoftDeletes;
    use HasLocalizedTranslations;
    use HasEntityStatus;
    use Revisionable;

    /** Traducible: {"es": ..., "en": ...} */
    public array $translatable = ['name'];

    protected $fillable = ['name'];

    public function revisionName(): string
    {
        return $this->name;
    }

    public function works(): BelongsToMany
    {
        return $this->belongsToMany(Work::class, 'works_tags')->withTimestamps();
    }

    public function scopePopular(Builder $query): Builder
    {
        return $query->withCount('works')->orderByDesc('works_count');
    }

    /** Orden alfabético en el idioma actual (si falta, castellano). */
    public function scopeAlphabetical(Builder $query): Builder
    {
        return $query->orderByTranslation('name');
    }

    /** Búsqueda por name (cualquier idioma) o abreviatura; ignora mayúsculas y tildes. */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%' . addcslashes($term, '%_\\') . '%';

        return $query->where(function (Builder $q) use ($term, $like) {
            $q->whereTranslationLike('name', $term);
        });
    }

    /**
     * Busca el tag por nombre en cualquier idioma (ignora mayúsculas y tildes) y, si no existe,
     * lo crea en $locale (por defecto, el idioma actual). Si estaba borrado, lo restaura en vez de duplicarlo.
     * Las importadas de una API llegan con $locale = 'en': el nombre se guarda tal cual, sin traducir.
     */
    public static function findOrCreateNormalized(string $name, ?string $locale = null): self
    {
        $name = trim($name);

        $tag = static::withTrashed()->whereTranslationIs('name', $name)->first();

        if ($tag?->trashed()) {
            $tag->restore();
        }

        return $tag ?? static::create(['name' => $locale ? [$locale => $name] : $name]);
    }
}
