<?php

namespace App\Models;

use App\Enums\ArticleType;
use App\Enums\PolicyAudience;
use App\Enums\PostFilterType;
use App\Enums\PostHiddenReason;
use App\Enums\PostType;
use App\Enums\UserRole;
use App\Models\Concerns\HasLocalizedTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * Aportación de un usuario: solo su autor la edita.
 *
 * Un article pertenece a UN work (work_id) o a UN author (author_id), nunca a ambos (CHECK en BD).
 * - unique(user_id, work_id): un usuario escribe un solo post por work.
 * - unique(author_id): un author tiene un único artículo.
 * article_type no es columna: se deduce de qué FK está rellena.
 */
class Post extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use SoftDeletes;
    use HasLocalizedTranslations;

    private const CONTENT_DISK = 'local';
    private const DEFAULT_LOCALE = 'es';
    private const SUPPORTED_LOCALES = ['es', 'en'];

    /**
     * Caracteres de texto (sin imágenes ni espacios repetidos) que necesita el contenido para publicarse
     * o programarse. Por debajo solo puede quedar como borrador.
     * Ver MarkdownService::textLength y PostFormRules (StorePost / UpdatePost).
     */
    public const MIN_PUBLISH_LENGTH = 500;

    /** Primera fecha de publicación que se puede poner: la web no existía antes */
    public const MIN_PUBLISH_DATE = '2025-01-01';

    /** Traducibles: {"es": ..., "en": ...}. El contenido va en .md por idioma (contentPath). */
    public array $translatable = ['title', 'description'];

    protected $appends = ['article_type'];

    /** No llegan al navegador: el taller los pide con makeVisible() */
    protected $hidden = ['hidden_at', 'hidden_reason'];

    /** featured_at no es asignable: se cambia con feature() / unfeature(). */
    /** Días que la home avisa de un cambio en un texto legal */
    public const int ANNOUNCED_DAYS = 30;

    protected $fillable = [
        'title',
        'publish_date',
        'description',
        'code',
        'type',
        'audience',
        'user_id',
        'work_id',
        'author_id',
    ];

    protected function casts(): array
    {
        return [
            'type'        => PostType::class,
            // Solo políticas: a quién van dirigidas
            'audience'    => PolicyAudience::class,
            'announced_at' => 'datetime',
            'user_id'     => 'integer',
            'work_id'     => 'integer',
            'author_id'   => 'integer',
            'featured_at' => 'datetime',
            // Cuándo aceptó su autor las condiciones de post_create (se piden en cada post)
            'terms_accepted_at' => 'datetime',
            // Oculto: no es público (publishPosts, isPublished). Ver hide() / unhide()
            'hidden_at'     => 'datetime',
            'hidden_reason' => PostHiddenReason::class,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery');
    }

    /**
     * 'crop': versión recortada de una imagen de la galería. Solo existe si el autor la ha recortado
     * (Media::applyCrop), y se genera en el momento: al guardar, el post ya debe mostrarla.
     */
    public function registerMediaConversions(?BaseMedia $media = null): void
    {
        $area = $media?->getCustomProperty(Media::CROP . '.px');

        if ($area) {
            $this->addMediaConversion(Media::CROP)
                ->performOnCollections('gallery')
                ->manualCrop($area['width'], $area['height'], $area['x'], $area['y'])
                ->keepOriginalImageFormat()
                ->nonQueued();
        }
    }

    // --- Relaciones ---

    /** Usuario al que pertenece */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Work del artículo (solo article_type = work). */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }

    /** Author del artículo (solo article_type = author). */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reports(): BelongsToMany
    {
        return $this->belongsToMany(Report::class, 'reports_post');
    }

    public function violationLogs(): HasMany
    {
        return $this->hasMany(ViolationLog::class);
    }

    // --- Accessors ---

    /** work | author | null, según qué FK esté rellena. */
    protected function articleType(): Attribute
    {
        return Attribute::get(fn() => match (true) {
            $this->work_id !== null   => ArticleType::Work,
            $this->author_id !== null => ArticleType::Author,
            default                   => null,
        });
    }

    // --- Scopes ---

    public function scopeOfType(Builder $query, PostType $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeArticles(Builder $query): Builder
    {
        return $query->ofType(PostType::Article);
    }

    public function scopeOfArticleType(Builder $query, ArticleType $type): Builder
    {
        return $query->articles()->whereNotNull(match ($type) {
            ArticleType::Work   => 'work_id',
            ArticleType::Author => 'author_id',
        });
    }

    public function scopePolicies(Builder $query): Builder
    {
        return $query->ofType(PostType::Policy);
    }

    /** Textos legales cuyo cambio se avisa en la home (PostContentController::announce) */
    public function scopeAnnounced(Builder $query): Builder
    {
        return $query->where('type', PostType::Legality)->where('announced_at', '>', now()->subDays(self::ANNOUNCED_DAYS));
    }

    /** Último día del aviso, o null si no hay */
    public function announcedUntil(): ?string
    {
        $until = $this->announced_at?->addDays(self::ANNOUNCED_DAYS);

        return $until?->isFuture() ? $until->toDateString() : null;
    }

    /** Políticas del índice de $viewer: editores y administradores, todas; los demás, solo las de usuarios */
    public function scopePoliciesFor(Builder $query, ?User $viewer): Builder
    {
        return $query->policies()->when(
            ! $viewer?->hasRoleAtLeast(UserRole::Editor),
            fn(Builder $q) => $q->where('audience', PolicyAudience::Users),
        );
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->whereNotNull('featured_at');
    }

    /**
     * Posts que $user puede gestionar en su diálogo de destacados: todos sus artículos de obra publicados
     * y los que ya tiene destacados. Las biografías no: son de la comunidad.
     */
    public function scopeFeaturableBy(Builder $query, User $user): Builder
    {
        return $query->ownedBy($user)->ofArticleType(ArticleType::Work)->where(fn(Builder $q) => $q
            ->where(fn(Builder $published) => $published->publishPosts())
            ->orWhere(fn(Builder $own) => $own->featured()));
    }

    /**
     * Lo que puede ver $viewer: sin los posts de obras para adultos ni las biografías de sus autores
     * si no tiene edad (User::canSeeAdultContent). Los demás posts no tienen obra ni autor y no cambian.
     */
    public function scopeVisibleTo(Builder $query, ?User $viewer): Builder
    {
        return $query->when(! User::canSeeAdult($viewer), fn(Builder $q) => $q
            ->whereDoesntHave('work', fn(Builder $work) => $work->where('is_adult', true))
            ->whereDoesntHave('author', fn(Builder $author) => $author->whereHas('works', fn(Builder $work) => $work->where('is_adult', true))));
    }

    /** Si es de una obra para adultos o la biografía de un autor que tiene alguna */
    public function isAdult(): bool
    {
        return match (true) {
            $this->work_id !== null   => (bool) $this->work?->is_adult,
            $this->author_id !== null => (bool) $this->author?->hasAdultWorks(),
            default                   => false,
        };
    }

    public function scopePublishPosts(Builder $query): Builder
    {
        return $query
            ->whereNotNull('publish_date')
            ->where('publish_date', '<=', now())
            ->whereNull('hidden_at');
    }

    /** Ya estaban publicados cuando se ocultaron (no eran borrador ni programado) */
    public function scopePublishedWhenHidden(Builder $query): Builder
    {
        return $query->whereNotNull('publish_date')->whereRaw('publish_date <= DATE(hidden_at)');
    }

    /**
     * Ocultos de un ex editor que se borran a los 30 días (ContentPurgeService): los de motivo author_left y,
     * si los tenía que borrar igualmente (no quiere conservarlos, o eran borrador o programado), los retirados.
     */
    public function scopeAwaitingAuthorPurge(Builder $query): Builder
    {
        return $query->ofArticleType(ArticleType::Work)
            ->whereNotNull('hidden_at')
            ->whereHas('user', fn(Builder $user) => $user->where('role', UserRole::User))
            ->where(fn(Builder $q) => $q
                ->where('hidden_reason', PostHiddenReason::AuthorLeft)
                ->orWhere(fn(Builder $withdrawn) => $withdrawn
                    ->where('hidden_reason', PostHiddenReason::Moderation)
                    ->where(fn(Builder $gone) => $gone
                        ->whereHas('user', fn(Builder $user) => $user->where('keeps_posts', false))
                        ->orWhereNull('publish_date')
                        ->orWhereRaw('publish_date > DATE(hidden_at)'))));
    }

    /** Lo que se puede reclamar (Public\ClaimController / StoreClaim): artículos publicados */
    public function scopeClaimable(Builder $query): Builder
    {
        return $query->articles()->publishPosts();
    }

    /** Búsqueda parcial por título en cualquier idioma (ignora mayúsculas y tildes). */
    public function scopeSearchTitle(Builder $query, string $term): Builder
    {
        return $query->whereTranslationLike('title', $term);
    }

    /** Filtra por estado de publicación: publicados, programados (pending), borradores, papelera o todos (sin la papelera) */
    public function scopePostStatus(Builder $query, PostFilterType $type): Builder
    {
        $today = now()->toDateString();

        return match ($type) {
            PostFilterType::Publish  => $query->whereNull('hidden_at')->whereNotNull('publish_date')->whereDate('publish_date', '<=', $today),
            PostFilterType::Pendings => $query->whereNull('hidden_at')->whereDate('publish_date', '>', $today),
            PostFilterType::Drafts   => $query->whereNull('publish_date'),
            PostFilterType::Trash    => $query->onlyTrashed(),
            PostFilterType::All      => $query,
        };
    }

    // --- Estado ---

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /**
     * Artículo de un autor: su biografía. Hay una sola en toda la web y es de la comunidad: la firma un
     * administrador (communityOwner), la escribe cualquier editor y sus cambios se revisan con la ficha
     * del autor (Author::revisionState).
     */
    public function isAuthorArticle(): bool
    {
        return $this->author_id !== null;
    }

    /** Quién escribe el contenido: en una biografía, cualquier editor; en una política o una página del sitio, cualquier administrador; en el resto, solo su autor y mientras sea editor */
    public function canBeWrittenBy(User $user): bool
    {
        return match (true) {
            $this->isAuthorArticle()           => $user->hasRoleAtLeast(UserRole::Editor),
            $this->type !== PostType::Article  => $user->isAdmin(),
            default                            => $this->isOwnedBy($user) && $user->hasRoleAtLeast(UserRole::Editor),
        };
    }

    /** A quién se asocia una biografía nueva: al administrador que la crea o, si es un editor, al primero de la web */
    public static function communityOwner(User $creator): User
    {
        return $creator->isAdmin() ? $creator : (User::primaryAdmin() ?? $creator);
    }

    public function isPublished(): bool
    {
        return $this->hidden_at === null
            && $this->publish_date !== null && $this->publish_date <= now()->toDateString();
    }

    /**
     * URL pública del post ("Ver" en el taller y en su formulario), o null si aún no se puede ver.
     * - article de obra: works.posts.show, donde su autor edita el contenido. Publicados o, si quien
     *   mira ($viewer) es su autor, también sin publicar: un post nuevo se escribe antes de publicarse.
     * - article de autor: la página del autor. Sin publicar, solo para quien puede escribirlo (editores).
     * - legality / policies / community: su página fija, por su code. Una política sin publicar, solo para administradores.
     */
    public function showUrl(?User $viewer = null): ?string
    {
        return match ($this->type) {
            PostType::Legality  => $this->code ? route('legality.show', $this->code) : null,
            PostType::Policy    => $this->code && $this->isVisibleTo($viewer) ? route('policies.show', $this->code) : null,
            PostType::Community => route('community'),
            PostType::Article   => match (true) {
                $this->work_id !== null && $this->isVisibleTo($viewer)
                                            => route('works.posts.show', [$this->work, $this->id]),
                ! $this->isVisibleTo($viewer) => null,
                $this->author_id !== null   => route('authors.show', $this->author),
                default                     => null,
            },
        };
    }

    /**
     * Publicado, o quien puede escribirlo: los únicos que ven el post antes de publicarse. Uno retirado lo abre
     * además un administrador, para revisarlo (solo lectura). Nunca el de una obra para adultos a quien no tiene edad.
     */
    public function isVisibleTo(?User $viewer): bool
    {
        return ($this->isPublished() || ($viewer !== null && ($this->canBeWrittenBy($viewer)
                || ($viewer->isAdmin() && $this->hidden_reason === PostHiddenReason::Moderation))))
            && $this->isAdultVisibleTo($viewer);
    }

    /** Obra para adultos (o biografía de un autor con alguna): solo para quien tiene edad (User::canSeeAdultContent) */
    public function isAdultVisibleTo(?User $viewer): bool
    {
        return User::canSeeAdult($viewer) || ! $this->isAdult();
    }

    public function isFeatured(): bool
    {
        return $this->featured_at !== null;
    }

    // --- Oculto ---

    /**
     * Deja de ser público sin tocar updated_at ni la fecha de publicación. Un post retirado (moderation)
     * conserva ese motivo aunque después se oculte por otro; la fecha sí se renueva, porque desde ella
     * cuentan los 30 días. Retirar uno ya oculto no reinicia esa cuenta.
     */
    public function hide(PostHiddenReason $reason): void
    {
        $this->forceFill([
            'hidden_at'     => $reason === PostHiddenReason::Moderation ? ($this->hidden_at ?? now()) : now(),
            'hidden_reason' => $this->hidden_reason === PostHiddenReason::Moderation ? PostHiddenReason::Moderation : $reason,
        ]);

        static::withoutTimestamps(fn() => $this->save());
    }

    /** @param PostHiddenReason|null $remaining Si aún debe seguir oculto por otra causa: conserva la fecha */
    public function unhide(?PostHiddenReason $remaining = null): void
    {
        $this->forceFill(['hidden_at' => $remaining ? $this->hidden_at : null, 'hidden_reason' => $remaining]);

        static::withoutTimestamps(fn() => $this->save());
    }

    /**
     * Motivo por el que debe seguir oculto al levantar el que tiene (volver a mostrar, levantar un baneo),
     * según cómo esté su autor ahora; null = puede verse.
     */
    public function remainingHiddenReason(User $author): ?PostHiddenReason
    {
        return match (true) {
            $author->deletion_requested_at !== null => PostHiddenReason::AccountDeletion,
            BannedUser::purgePending($author->email) => PostHiddenReason::Banned,
            ! $author->hasRoleAtLeast(UserRole::Editor) && (
                $author->keeps_posts === false
                || $this->publish_date === null
                || $this->publish_date > $this->hidden_at->toDateString()
            ) => PostHiddenReason::AuthorLeft,
            default => null,
        };
    }

    /** Nombre de archivo en las copias (Drive y ZIP). El id evita que dos posts con el mismo título se confundan */
    public function fileName(string $locale): string
    {
        $title = Str::slug(Str::limit($this->getTranslation('title', $locale), 100, '')) ?: 'post';

        return "{$title}-{$this->id}";
    }

    // --- Destacados ---

    /**
     * Marca el post como destacado. Solo lo hace su autor, dentro de su límite. Las reglas (publicado, cupo con lockForUpdate, permisos)
     * se comprueban antes, en UpdateFeaturedPosts y FeaturedPostService.
     */
    public function feature(): bool
    {
        return $this->forceFill(['featured_at' => now()])->save();
    }

    public function unfeature(): bool
    {
        return $this->forceFill(['featured_at' => null])->save();
    }

    // --- Galería ---

    /**
     * Nombre libre en la galería para una imagen nueva. Es la clave de ![alt](media:clave):
     * debe ser un slug, no repetirse en el post y no quedar vacía ("日本の猫" → "imagen").
     */
    public function uniqueMediaKey(string $name): string
    {
        $base = Str::slug(Str::limit($name, 200, '')) ?: 'imagen';

        // toBase(): colección normal de strings (la de media espera modelos en contains())
        $used = $this->getMedia('gallery')->toBase()->map(fn($media) => Str::slug($media->name));

        for ($key = $base, $i = 2; $used->contains($key); $i++) {
            $key = "{$base}-{$i}";
        }

        return $key;
    }

    // --- Contenido ---

    public function contentPath(string $locale): ?string
    {
        $disk = Storage::disk(self::CONTENT_DISK);

        $candidates = in_array($locale, self::SUPPORTED_LOCALES, true)
            ? [$locale, self::DEFAULT_LOCALE]
            : [self::DEFAULT_LOCALE];

        foreach (array_unique($candidates) as $candidate) {
            $path = $this->contentDirectory() . "/content_{$candidate}.md";

            if ($disk->exists($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function contentDirectory(): string
    {
        return 'posts/' . $this->getKey();
    }

    // --- Consultas ---

    /** Destacados publicados de works, con su work, agrupados por usuario (home). */
    public static function featuredGroupedByUser(): Collection
    {
        return static::ofArticleType(ArticleType::Work)
            ->featured()
            ->publishPosts()
            ->with(['work.media', 'work.tags', 'work.authors', 'user'])
            ->latest('featured_at')
            ->get()
            ->groupBy('user_id');
    }

    // --- Caché ---

    /**
     * Clave de la caché de posts legality (prop compartida `terms`).
     * Lleva el idioma: lo cacheado son títulos YA traducidos (toArray), uno por idioma.
     */
    public static function legalityCacheKey(?string $locale = null): string
    {
        return 'legality_posts.' . ($locale ?? app()->getLocale());
    }

    public static function forgetLegalityCache(): void
    {
        foreach (config('app.available_locales') as $locale) {
            Cache::forget(static::legalityCacheKey($locale));
        }
    }

    protected static function booted(): void
    {
        static::saved(fn() => static::forgetLegalityCache());
        static::deleted(fn() => static::forgetLegalityCache());

        // Solo se destacan posts publicados: al pasar a borrador o programado pierde el destacado.
        static::saving(function (Post $post) {
            if ($post->isFeatured() && ! $post->isPublished()) {
                $post->featured_at = null;
            }
        });

        // Un post eliminado pierde su destacado (el soft delete solo escribe deleted_at).
        static::deleted(function (Post $post) {
            if ($post->isFeatured()) {
                static::withTrashed()->whereKey($post->getKey())->update(['featured_at' => null]);
            }
        });
    }
}
