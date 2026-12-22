<?php

namespace App\Models;

use App\Casts\JsonMap;
use App\Casts\StringList;
use App\Casts\WorkLinks;
use App\DTO\WorkDetails\WorkDetails;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Models\Concerns\HasEntityStatus;
use App\Models\Concerns\HasExternalReferences;
use App\Models\Concerns\HasLocalizedTranslations;
use App\Models\Concerns\Revisionable;
use App\Models\Contracts\Moderated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * Ficha neutra de una obra: de la comunidad, nadie es su dueño.
 * Escribir posts sobre ella no da poder sobre la ficha. Cada cambio queda en entity_revisions.
 */
class Work extends Model implements HasMedia, Moderated
{
    use HasFactory;
    use InteractsWithMedia;
    use HasSlug;
    use SoftDeletes;
    use HasLocalizedTranslations;
    use HasEntityStatus;
    use HasExternalReferences;
    use Revisionable;

    /** Traducibles: {"es": ..., "en": ...}. category y medium se traducen en lang/, no aquí. */
    public array $translatable = ['title', 'sinopsi'];

    protected $appends = ['cover_url'];

    /** Para la portada enlazada (cover_url): una consulta por listado, no una por obra. No viaja en el JSON */
    protected $with = ['externalReference'];
    protected $hidden = ['externalReference'];

    /** Valores del filtro para adultos (?adult=) */
    public const string ADULT_ALL = 'all';
    public const string ADULT_SAFE = 'safe';
    public const string ADULT_EXPLICIT = 'explicit';
    public const array ADULT_FILTERS = [self::ADULT_ALL, self::ADULT_SAFE, self::ADULT_EXPLICIT];

    /** Títulos alternativos: hasta 30, de 1 a 150 caracteres (WorkSchema) */
    public const int MAX_SYNONYMS = 30;
    /** Las siglas cortas («SnK», «FMA») se repiten entre obras: no cuentan como posible duplicado */
    private const int MIN_DUPLICATE_SYNONYM = 4;

    /**
     * Los títulos alternativos no repiten el título (en ningún idioma) ni la abreviatura.
     * Aquí y no en el cast: vale igual para el formulario y para las importaciones.
     */
    protected static function booted(): void
    {
        // Solo los detalles de su medio: al cambiar de medio se descartan los demás. Igual para formulario e importaciones
        static::saving(function (Work $work) {
            if ($work->medium && $work->isDirty(['details', 'medium'])) {
                $work->details = WorkDetails::clean($work->medium, $work->details);
            }
        });

        static::saving(function (Work $work) {
            if (! $work->isDirty(['synonyms', 'title', 'abbreviation'])) {
                return;
            }

            $taken = collect([...array_values($work->getTranslations('title')), $work->abbreviation])
                ->filter(fn($value) => is_string($value) && filled($value))
                ->map(fn(string $value) => StringList::key($value))
                ->all();

            $work->synonyms = array_values(array_filter(
                $work->synonyms,
                fn(string $synonym) => ! in_array(StringList::key($synonym), $taken, true),
            ));
        });
    }

    protected $fillable = [
        'title',
        'abbreviation',
        'synonyms',
        'category',
        'publish_date',
        'sinopsi',
        'medium',
        'series_id',
        'details',
        'links',
        // Lo marca cualquier editor; desmarcarlo, solo un administrador (Admin\WorkController::save)
        'is_adult',
    ];

    protected function casts(): array
    {
        return [
            'category'     => WorkCategory::class,
            'medium'       => WorkMedium::class,
            'publish_date' => 'date',
            'synonyms'     => StringList::class . ':' . self::MAX_SYNONYMS,
            'details'      => JsonMap::class,
            'links'        => WorkLinks::class,
            'home_at'      => 'datetime',
            'home_order'   => 'integer',
            'is_adult'     => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    // --- Revisión (RevisionService) ---

    protected function revisionRelations(): array
    {
        return ['authors', 'tags'];
    }

    public function revisionImage(): ?string
    {
        return 'cover';
    }

    public function revisionName(): string
    {
        return $this->title;
    }

    // --- Relaciones ---

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class, 'works_authors')->withTimestamps();
    }

    /** Serie a la que pertenece, como mucho una. El universo, si lo hay, es el de la serie */
    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    /** Posts sobre esta obra (posts.work_id). Un usuario tiene como máximo uno. */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Posts publicados de esta obra, el más reciente primero y con su autor. Sin borradores,
     * programados ni borrados.
     *
     * @return EloquentCollection<int, Post>
     */
    public function publishedPosts(): EloquentCollection
    {
        return $this->posts()->publishPosts()->with('user')->latest('publish_date')->latest('id')->get();
    }

    /** Si la obra tiene algún post publicado. Una consulta EXISTS: no carga los posts */
    public function hasPosts(): bool
    {
        return $this->posts()->publishPosts()->exists();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'works_tags')->withTimestamps();
    }

    // --- Scopes ---

    /**
     * Lo que puede ver $viewer: sin las obras para adultos si no tiene edad (User::canSeeAdultContent).
     * Explícito y no global: tickets, copias y comandos deben verlas todas.
     */
    public function scopeVisibleTo(Builder $query, ?User $viewer): Builder
    {
        return $query->when(! User::canSeeAdult($viewer), fn(Builder $q) => $q->where($q->qualifyColumn('is_adult'), false));
    }

    /** Las que nunca salen en la home, para nadie */
    public function scopeForEveryone(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('is_adult'), false);
    }

    /** Filtro «Todo / Sin contenido explícito / Solo contenido explícito» del índice (WorkFilters) */
    public function scopeAdultFilter(Builder $query, string $value): Builder
    {
        return match ($value) {
            self::ADULT_SAFE     => $query->where($query->qualifyColumn('is_adult'), false),
            self::ADULT_EXPLICIT => $query->where($query->qualifyColumn('is_adult'), true),
            default              => $query,
        };
    }

    public function scopeOfCategory(Builder $query, WorkCategory $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeOfMedium(Builder $query, WorkMedium $medium): Builder
    {
        return $query->where('medium', $medium);
    }

    /** Obras de una serie o, si es un universo, también las de sus series */
    public function scopeInSeries(Builder $query, int $seriesId): Builder
    {
        return $query->whereIn('series_id', Series::query()->select('id')->whereKey($seriesId)->orWhere('parent_id', $seriesId));
    }

    public function scopeWithTag(Builder $query, int $tagId): Builder
    {
        return $query->whereHas('tags', fn(Builder $q) => $q->where('tags.id', $tagId));
    }

    /** Obras con al menos un post destacado y publicado. */
    public function scopeWithFeaturedPost(Builder $query): Builder
    {
        return $query->whereHas('posts', fn(Builder $q) => $q->featured()->publishPosts());
    }

    /** Búsqueda por título (cualquier idioma), abreviatura, título alternativo, serie o universo; ignora mayúsculas y tildes. */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%' . addcslashes($term, '%_\\') . '%';

        $key = '%' . addcslashes(StringList::key($term), '%_\\') . '%';

        return $query->where(function (Builder $q) use ($term, $like, $key) {
            $q->whereTranslationLike('title', $term)
                ->orWhere('abbreviation', 'like', $like)
                ->orWhere(fn(Builder $s) => $s->whereListLike('synonyms', $term))
                ->orWhereHas('series', fn(Builder $s) => $s->whereLike('name_key', $key)
                    ->orWhereHas('parent', fn(Builder $p) => $p->whereLike('name_key', $key)));
        });
    }

    /**
     * Posibles duplicados antes de crear una ficha ("¿te refieres a…?"): mismo slug, misma abreviatura,
     * mismo título en cualquier idioma, o títulos alternativos que coinciden en los dos sentidos
     * (el título nuevo con los guardados, los nuevos con títulos y alternativos guardados). Incluye las borradas.
     * Solo coincidencias completas; las siglas de 3 letras o menos no cuentan.
     *
     * Con $medium, solo las de ese medio: el manga y el anime de una historia son dos obras (WorkMedium::comparable).
     */
    public function scopePossibleDuplicates(Builder $query, string $title, ?string $abbreviation = null, array $synonyms = [], ?WorkMedium $medium = null): Builder
    {
        $slug = (new static)->slugFor($title);

        $names = collect([$title, ...StringList::clean($synonyms)])
            ->filter(fn(string $name) => mb_strlen(trim($name)) >= self::MIN_DUPLICATE_SYNONYM)
            ->unique(fn(string $name) => StringList::key($name));

        return $query->withTrashed()->when($medium, fn(Builder $m) => $m->whereIn('medium', $medium->comparable()))->where(function (Builder $q) use ($title, $slug, $abbreviation, $synonyms, $names) {
            $q->where('slug', $slug)
                ->orWhere(fn(Builder $t) => $t->whereTranslationIs('title', $title))
                ->when(filled($abbreviation), fn(Builder $a) => $a->orWhere('abbreviation', $abbreviation));

            foreach ($names as $name) {
                $q->orWhere(fn(Builder $s) => $s->whereListHas('synonyms', $name));
            }

            foreach (StringList::clean($synonyms) as $synonym) {
                if (mb_strlen($synonym) >= self::MIN_DUPLICATE_SYNONYM) {
                    $q->orWhere(fn(Builder $t) => $t->whereTranslationIs('title', $synonym));
                }
            }
        });
    }

    /** Obras activadas por el admin para la home, en su orden. */
    public function scopeOnHome(Builder $query): Builder
    {
        return $query->whereNotNull('home_at')->orderBy('home_order')->orderBy('home_at');
    }

    /**
     * Opciones de un select de obra: {id, title}, ordenadas por título. Sin las que no puede ver quien edita. Si el título se repite, con su medio: «Umineko · Manga».
     * Sin modelos completos se evita la consulta de cover_url por obra.
     */
    public static function options(): Collection
    {
        $works = static::query()->visibleTo(auth()->user())->get(['id', 'title', 'medium'])->toBase();
        $repeated = $works->countBy(fn(Work $work) => StringList::key($work->title))->filter(fn(int $count) => $count > 1);

        return $works
            ->map(fn(Work $work) => [
                'id'    => $work->id,
                'title' => $repeated->has(StringList::key($work->title))
                    ? $work->title . ' · ' . __("filters.works.mediums.{$work->medium->value}")
                    : $work->title,
            ])
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * Obras del diálogo que las elige por su portada (autores, series), ordenadas por título.
     * with('media') evita una consulta de cover_url por obra.
     */
    public static function gallery(): Collection
    {
        return static::query()
            ->visibleTo(auth()->user())
            ->with('media')
            ->get(['id', 'title', 'abbreviation', 'synonyms', 'medium', 'series_id'])
            ->map(fn(Work $work) => [
                'id'           => $work->id,
                'title'        => $work->title,
                'abbreviation' => $work->abbreviation,
                'synonyms'     => $work->synonyms,
                'medium'       => $work->medium,
                'cover_url'    => $work->cover_url,
                'series_id'    => $work->series_id,
            ])
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->toBase();
    }

    // --- Home (curación del admin) ---

    public function isOnHome(): bool
    {
        return $this->home_at !== null;
    }

    public function showOnHome(?int $order = null): bool
    {
        return $this->forceFill([
            'home_at'    => $this->home_at ?? now(),
            'home_order' => $order ?? $this->home_order,
        ])->save();
    }

    public function hideFromHome(): bool
    {
        return $this->forceFill(['home_at' => null, 'home_order' => null])->save();
    }

    // --- Tags ---

    /** Sincroniza tags por nombre (crea las que falten) y registra el cambio en el historial. */
    public function syncTagsByName(array $names): void
    {
        $ids = collect($names)
            ->map(fn(string $name) => Tag::findOrCreateNormalized($name)->id)
            ->all();

        $old = $this->tags()->pluck('tags.id')->all();

        $this->tags()->sync($ids);

        $this->recordRelationChange('tags', $old, $ids);
    }

    // --- Media ---

    /** La propia o, si no tiene, la enlazada de su fuente (AniList) */
    public function getCoverUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('cover') ?: $this->externalReference?->linkedCover();
    }

    // --- Slug ---

    /**
     * Siempre desde el título en castellano: la URL no cambia con el idioma.
     * Si ya está cogido, se añade el medio: umineko, umineko-anime, umineko-anime-2.
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn(Work $work) => $work->baseTranslation('title'))
            ->saveSlugsTo('slug')
            ->usingSuffixGenerator(fn(string $slug, int $iteration) => str_replace('_', '-', $this->medium->value) . ($iteration > 0 ? '-' . ($iteration + 1) : ''))
            ->doNotGenerateSlugsOnUpdate();
    }

    /** Slug que tendría un título (sin sufijo de unicidad). */
    public function slugFor(string $title): string
    {
        return Str::slug($title);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
