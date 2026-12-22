<?php

namespace App\Models;

use App\Casts\StringList;
use App\Models\Concerns\HasEntityStatus;
use App\Models\Concerns\Revisionable;
use App\Models\Contracts\Moderated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Serie: agrupa obras («Sakura no Series»). Si contiene otras series, es un universo («Nasuverso» → «Fate»).
 *
 * Solo agrupa: un nombre, una carátula opcional y lo que contiene. Los datos (fechas, temporadas…) son de cada obra.
 * Dos niveles: universo → series → obras. Las obras van siempre en una serie, nunca directamente en el universo.
 *
 * De la comunidad, como las obras: la gestiona cualquier editor en el taller (SeriesService) y cada cambio deja
 * un ticket. Al borrarla, sus obras y sus series no se tocan: en la papelera deja de verse y, si se restaura, vuelven.
 */
class Series extends Model implements HasMedia, Moderated
{
    use HasEntityStatus;
    use InteractsWithMedia;
    use SoftDeletes;
    use Revisionable {
        revisionState as private baseRevisionState;
        revisionIgnoredAttributes as private baseIgnoredAttributes;
    }

    public const int NAME_MIN = 2;
    public const int NAME_MAX = 150;
    /** Series por universo y obras por serie, en un mismo envío (SeriesSchema) */
    public const int MAX_SERIES = 20;
    public const int MAX_WORKS = 100;
    /** Obras de cada grupo que se listan en la ficha; el resto, en el listado filtrado */
    private const int GROUP_MAX = 12;

    protected $fillable = ['name', 'parent_id'];

    protected $hidden = ['name_key'];

    protected static function booted(): void
    {
        static::saving(function (Series $series) {
            $series->name = Str::squish($series->name);
            $series->name_key = StringList::key($series->name);
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('cover') ?: null;
    }

    // --- Revisión (RevisionService) ---

    protected function revisionIgnoredAttributes(): array
    {
        return [...$this->baseIgnoredAttributes(), 'name_key'];
    }

    /** Sus obras son 1:N (works.series_id), no una relación N:M de las que compara el trait */
    public function revisionState(): array
    {
        return [...$this->baseRevisionState(), 'works' => $this->sortedIds($this->works()->pluck('id')->all())];
    }

    public function revisionImage(): ?string
    {
        return 'cover';
    }

    public function revisionName(): string
    {
        return $this->name;
    }

    // --- Relaciones ---

    /** Su universo. Null también si el universo está en la papelera */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** Solo las directas: las de sus series están en children */
    public function works(): HasMany
    {
        return $this->hasMany(Work::class);
    }

    // --- Consultas ---

    public function scopeNamed(Builder $query, string $name): Builder
    {
        return $query->where('name_key', StringList::key($name));
    }

    /** Universos y series sueltas */
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereDoesntHave('parent');
    }

    /** Las que pueden tener obras: todas menos los universos */
    public function scopeWithoutChildren(Builder $query): Builder
    {
        return $query->whereDoesntHave('children');
    }

    /** Por nombre, sin mirar mayúsculas ni tildes */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->whereLike('name_key', '%' . addcslashes(StringList::key($term), '%_\\') . '%');
    }

    /**
     * Series donde cabe una obra, para los selectores: {id, name, parent}. Los universos no salen.
     *
     * @return Collection<int, array{id: int, name: string, parent: string|null}>
     */
    public static function options(): Collection
    {
        return static::query()->withoutChildren()->with('parent:id,name')->orderBy('name')->get()
            ->toBase()
            ->map(fn(Series $series) => ['id' => $series->id, 'name' => $series->name, 'parent' => $series->parent?->name]);
    }

    /**
     * Universos y series con obras, para el filtro de obras: {id, name, parent, universe}.
     * Elegir un universo trae las obras de todas sus series (Work::scopeInSeries).
     *
     * @return Collection<int, array{id: int, name: string, parent: string|null, universe: bool}>
     */
    public static function filterOptions(?User $viewer = null): Collection
    {
        // Sin las que solo tienen obras para adultos, si quien mira no puede verlas
        $visible = fn(Builder $work) => $work->visibleTo($viewer);

        return static::query()
            ->where(fn(Builder $q) => $q->whereHas('works', $visible)->orWhereHas('children', fn(Builder $child) => $child->whereHas('works', $visible)))
            ->with('parent:id,name')
            ->withExists('children')
            ->orderBy('name')
            ->get()
            ->toBase()
            ->map(fn(Series $series) => [
                'id'       => $series->id,
                'name'     => $series->name,
                'parent'   => $series->parent?->name,
                'universe' => $series->children_exists,
            ]);
    }

    /**
     * Grupos de una obra para su ficha: su serie y, si la hay, el universo que la contiene.
     *
     * @return array<int, array{id: int, name: string, cover_url: string|null, total: int, works: array, series: array}>
     */
    public static function groupsOf(Work $work, ?User $viewer = null): array
    {
        $own = $work->series;

        return $own === null ? [] : array_values(array_filter([$own->group($viewer), $own->parent?->group($viewer, $own)]));
    }

    /**
     * Sin las obras que $viewer no puede ver, tampoco en los totales.
     *
     * @param self|null $except La serie desde la que se sube: ya tiene su propio grupo
     */
    private function group(?User $viewer, ?self $except = null): array
    {
        return [
            'id'        => $this->id,
            'name'      => $this->name,
            'cover_url' => $this->cover_url,
            'total'     => $this->works()->visibleTo($viewer)->count(),
            'works'     => $this->works()
                ->visibleTo($viewer)
                ->orderByRaw('publish_date IS NULL')
                ->orderBy('publish_date')
                ->orderBy('id')
                ->limit(self::GROUP_MAX)
                ->get(['id', 'slug', 'title', 'medium', 'publish_date'])
                ->toBase()
                ->map(fn(Work $work) => [
                    'id'     => $work->id,
                    'slug'   => $work->slug,
                    'title'  => $work->title,
                    'medium' => $work->medium,
                    'year'   => $work->publish_date?->year,
                ])
                ->all(),
            'series' => $this->children()
                ->whereHas('works', fn(Builder $work) => $work->visibleTo($viewer))
                ->when($except, fn(Builder $q) => $q->whereKeyNot($except->id))
                ->withCount(['works' => fn(Builder $work) => $work->visibleTo($viewer)])
                ->orderBy('name')
                ->get()
                ->toBase()
                ->map(fn(Series $child) => ['id' => $child->id, 'name' => $child->name, 'total' => $child->works_count])
                ->all(),
        ];
    }
}
