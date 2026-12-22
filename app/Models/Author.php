<?php

namespace App\Models;

use App\Models\Concerns\HasEntityStatus;
use App\Models\Concerns\HasExternalReferences;
use App\Models\Concerns\HasLocalizedTranslations;
use App\Models\Concerns\Revisionable;
use App\Models\Contracts\Moderated;
use App\Services\MarkdownService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * Ficha neutra de una persona real: los cambios se aplican al momento y un administrador los revisa después.
 * El autor real verificado puede reclamarla mediante claims. Cada cambio queda en entity_revisions.
 *
 * Su biografía (article, única en toda la web) se modera con ella: mismo estado y mismos tickets.
 */
class Author extends Model implements HasMedia, Moderated
{
    use HasFactory;
    use InteractsWithMedia;
    use HasSlug;
    use SoftDeletes;
    use HasLocalizedTranslations;
    use HasEntityStatus;
    use HasExternalReferences;
    use Revisionable {
        revisionState as private ownRevisionState;
    }

    /** Traducibles: {"es": ..., "en": ...}. El nombre no se traduce. */
    public array $translatable = ['description'];

    protected $appends = ['profile_url'];

    protected $fillable = [
        'name',
        'last_name',
        'pseudonym',
        'birth_year',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'birth_year' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('profile')->singleFile();
    }

    // --- Revisión (RevisionService) ---

    protected function revisionRelations(): array
    {
        return ['works'];
    }

    public function revisionImage(): ?string
    {
        return 'profile';
    }

    /** La ficha y su biografía: así RevisionService ve los cambios de las dos */
    public function revisionState(): array
    {
        return [...$this->ownRevisionState(), ...$this->articleState()];
    }

    /**
     * Biografía para comparar antes y después, con claves propias: "article_title.es", "article_content.en"…
     * La galería, una línea por imagen (el # cambia al reemplazar su archivo).
     */
    private function articleState(): array
    {
        $post = $this->article()->with('media')->first();

        if (! $post) {
            return [];
        }

        $state = ['article_publish_date' => $post->publish_date];

        foreach ([
            'article_title'       => $post->getTranslations('title'),
            'article_description' => $post->getTranslations('description'),
            'article_content'     => app(MarkdownService::class)->raw($post),
        ] as $field => $texts) {
            foreach ($texts as $locale => $text) {
                $state["{$field}.{$locale}"] = $text;
            }
        }

        $state['article_gallery'] = $post->getMedia('gallery')->map(fn(Media $media) => implode(' · ', array_filter([
            "{$media->name} (#{$media->id})",
            ...array_values((array) $media->getCustomProperty(Media::ALT, [])),
            $media->crop ? json_encode($media->crop) : null,
        ])))->implode("\n");

        return $state;
    }

    public function revisionName(): string
    {
        return $this->display_name;
    }

    // --- Media ---

    public function getProfileUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('profile') ?: null;
    }

    // --- Relaciones ---

    public function works(): BelongsToMany
    {
        return $this->belongsToMany(Work::class, 'works_authors')->withTimestamps();
    }

    /** Único artículo del author (posts.author_id es unique). */
    public function article(): HasOne
    {
        return $this->hasOne(Post::class);
    }

    // --- Accessors ---

    protected function displayName(): Attribute
    {
        return Attribute::get(
            fn() => $this->pseudonym ?: trim("{$this->name} {$this->last_name}")
        );
    }

    // --- Estado ---

    /** Tiene artículo vigente (los borrados con soft delete no cuentan). */
    public function hasLiveArticle(): bool
    {
        return $this->article()->exists();
    }

    // --- Scopes ---

    /**
     * Lo que puede ver $viewer: un autor con alguna obra para adultos queda oculto, con su biografía,
     * aunque tenga otras normales. Esas obras se ven, con su nombre sin enlace (withRestriction).
     */
    public function scopeVisibleTo(Builder $query, ?User $viewer): Builder
    {
        return $query->when(! User::canSeeAdult($viewer), fn(Builder $q) => $q->whereDoesntHave('works', fn(Builder $work) => $work->where('is_adult', true)));
    }

    /**
     * Añade «restricted»: true si $viewer no puede abrir su ficha. El frontend pone entonces el nombre sin enlace.
     * Para las listas de autores de una obra (works.authors).
     */
    public function scopeWithRestriction(Builder $query, ?User $viewer): Builder
    {
        return User::canSeeAdult($viewer)
            ? $query
            : $query->withExists(['works as restricted' => fn(Builder $work) => $work->where('is_adult', true)]);
    }

    public function hasAdultWorks(): bool
    {
        return $this->works()->where('is_adult', true)->exists();
    }

    public function scopeWithoutArticle(Builder $query): Builder
    {
        return $query->whereDoesntHave('article');
    }

    public function scopeBirthYear(Builder $query, int $year): Builder
    {
        return $query->where('birth_year', '>=', $year);
    }

    /** Busca cada palabra en nombre, apellido o seudónimo. */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $tokens = preg_split('/\s+/', trim($term), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($tokens as $token) {
            $like = '%' . addcslashes($token, '%_\\') . '%';

            $query->where(function (Builder $q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('pseudonym', 'like', $like);
            });
        }

        return $query;
    }

    /** Posibles duplicados antes de crear una ficha: mismo slug o mismo seudónimo. Incluye las borradas. */
    public function scopePossibleDuplicates(Builder $query, ?string $name, ?string $lastName, ?string $pseudonym): Builder
    {
        $display = $pseudonym ?: trim("{$name} {$lastName}");

        return $query->withTrashed()->where(function (Builder $q) use ($display, $pseudonym) {
            $q->where('slug', Str::slug($display))
                ->when(filled($pseudonym), fn(Builder $p) => $p->orWhere('pseudonym', $pseudonym));
        });
    }

    /** Opciones de un select de autor: {id, name}, ordenadas por nombre visible. */
    public static function options(): Collection
    {
        return static::query()
            ->get(['id', 'name', 'last_name', 'pseudonym'])
            ->toBase()
            ->map(fn(Author $author) => ['id' => $author->id, 'name' => $author->display_name])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    // --- Slug ---

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn(Author $author) => $author->display_name)
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
