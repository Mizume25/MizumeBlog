<?php

namespace App\Models;

use App\Models\Comment;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use App\Enums\MediaType;
use App\Enums\UserRole;
use App\Enums\ConsentContext;
use App\Enums\AdultAccess;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Override;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property UserRole|null $role
 * @property string|null $uuid
 * @property \Illuminate\Support\Carbon|null $birth_date
 */
class User extends Authenticatable implements MustVerifyEmail, HasMedia, HasLocalePreference
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, MustVerifyEmailTrait, InteractsWithMedia;

    /** Caché de needsCommunityTerms() durante la petición (controlador y FormRequest la consultan) */
    private ?bool $needsCommunityTermsCache = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'avatar',
        'uuid'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'birth_date',   // solo se envía a la configuración de su propia cuenta (ProfileController::edit)
        // Un usuario cargado en un post o comentario llega al navegador de cualquiera: solo id, uuid, nombre y foto.
        // Quien necesite más (backoffice, su propia cuenta) lo pide con only() o campo a campo
        'email',
        'email_verified_at',
        'google_id',
        'role',
        'featured_quota',
        'community_terms_accepted_at',
        'keeps_posts',
        'editor_left_at',
        'editor_left_reason',
        'editor_left_by_admin',
        'locale',
        'deletion_requested_at',
        'contributions_exported_at',
        'keeps_posts_announced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birth_date' => 'date',
            'password' => 'hashed',
            'role' => UserRole::class,
            'featured_quota' => 'integer',
            'community_terms_accepted_at' => 'datetime',
            'keeps_posts' => 'boolean',
            'editor_left_at' => 'datetime',
            'editor_left_by_admin' => 'boolean',
            'deletion_requested_at' => 'datetime',
            'contributions_exported_at' => 'datetime',
            'keeps_posts_announced_at' => 'datetime',
        ];
    }

    /**
     * 'library': imágenes que ha subido a la mediateca y aún no usa ningún post. No son suyas:
     * Spatie exige un modelo, y así se sabe quién puede editarlas o borrarlas (MediaPolicy).
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaType::Library->value);
    }

    /**
     * Comentarios Respuesta Relacionado
     * @return HasMany 
     */
    public function comments()
    {
        return $this->hasMany(Comment::class, 'user_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }


    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }


    /** Nuevas Funciones para la version 1.4.0 */

    /** Funciones para agregar campo uuid  publico automaticamente */
    public static function booted()
    {
        static::creating(function (User $user) {
            if (empty($user->uuid)) $user->uuid = Str::uuid();
        });

        // Al ser editor, sus posts se quedan aunque deje de serlo. Lo que haya elegido (false) no se pisa
        static::saving(function (User $user) {
            if ($user->keeps_posts === null && $user->hasRoleAtLeast(UserRole::Editor)) {
                $user->keeps_posts = true;
            }
        });
    }

    /** Devolvemos uuid publico */
    public function getRouteKeyName()
    {
        return 'uuid';
    }


    /** Su Google Drive (copia de seguridad e imágenes); null si no lo ha conectado. */
    public function driveConnection(): HasOne
    {
        return $this->hasOne(DriveConnection::class);
    }

    public function violationLogs(): HasMany
    {
        return $this->hasMany(ViolationLog::class);
    }

    public function bansIssued(): HasMany
    {
        return $this->hasMany(BannedUser::class, 'banned_by');
    }

    public function resolvedReports(): HasMany
    {
        return $this->hasMany(Report::class, 'resolved_by');
    }

    // --- Idioma de sus correos ---

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    /** El suyo y, si aún no se ha guardado, el activo: el worker no conoce la cookie 'lang' de la petición */
    public function mailLocale(): string
    {
        return $this->preferredLocale() ?? app()->getLocale();
    }

    // --- Emails de cuenta (en cola) ---
    // El idioma se fija aquí (ver mailLocale).

    public function sendEmailVerificationNotification(): void
    {
        $this->notify((new VerifyEmailNotification)->locale($this->mailLocale()));
    }

    /** @param string $token */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify((new ResetPasswordNotification($token))->locale($this->mailLocale()));
    }

    // --- Fichas y revisiones ---

    /** Revisiones propuestas (o cambios directos) de este usuario sobre fichas neutras. */
    public function revisions(): HasMany
    {
        return $this->hasMany(EntityRevision::class);
    }

    /** Revisiones que este usuario ha moderado. */
    public function reviewedRevisions(): HasMany
    {
        return $this->hasMany(EntityRevision::class, 'reviewed_by');
    }

    public function createdWorks(): HasMany
    {
        return $this->hasMany(Work::class, 'created_by');
    }

    public function createdAuthors(): HasMany
    {
        return $this->hasMany(Author::class, 'created_by');
    }

    // --- Condiciones de contribución (ver terminos_de_aceptacion en CLAUDE.md) ---

    /**
     * true si tiene que aceptar las condiciones de la comunidad (work, author, tag, imagen):
     * nunca las ha aceptado o han cambiado después de aceptarlas. Sin términos activos no se pide nada.
     */
    public function needsCommunityTerms(): bool
    {
        if ($this->needsCommunityTermsCache !== null) {
            return $this->needsCommunityTermsCache;
        }

        $last = ConsentTerm::lastUpdate(ConsentContext::EntityContribution);

        return $this->needsCommunityTermsCache = $last !== null
            && ($this->community_terms_accepted_at === null || $this->community_terms_accepted_at->lt($last));
    }

    /** Registra que ha aceptado la versión vigente de las condiciones de la comunidad. */
    public function acceptCommunityTerms(): void
    {
        $this->forceFill(['community_terms_accepted_at' => now()])->save();
        $this->needsCommunityTermsCache = false;
    }

    // --- Baja como editor ---

    /** Apunta cuándo y por qué deja de ser editor. No guarda: va con el cambio de rol */
    public function markEditorLeft(?string $reason, bool $byAdmin): static
    {
        return $this->forceFill([
            'editor_left_at'       => now(),
            'editor_left_reason'   => $byAdmin ? $reason : null,
            'editor_left_by_admin' => $byAdmin,
        ]);
    }

    /**
     * Lo que se le enseña a él (perfil y solicitud de editor). Sin decir qué administrador fue.
     *
     * @return array{date: string, byAdmin: bool, reason: string|null}|null null si no lo ha dejado
     */
    public function editorLeft(): ?array
    {
        return $this->editor_left_at === null || $this->hasRoleAtLeast(UserRole::Editor) ? null : [
            'date'    => $this->editor_left_at->format('Y-m-d'),
            'byAdmin' => $this->editor_left_by_admin,
            'reason'  => $this->editor_left_reason,
        ];
    }

    // --- Destacados ---

    /** Sus posts destacados: todos los elige él y consumen su límite. */
    public function featuredPosts(): HasMany
    {
        return $this->posts()->featured();
    }

    public function featuredQuotaUsed(): int
    {
        return $this->featuredPosts()->count();
    }

    /** Solo guarda el límite. El admin lo cambia con FeaturedPostService::setQuota, que quita los que sobran. */
    public function setFeaturedQuota(int $quota): bool
    {
        return $this->forceFill(['featured_quota' => max(0, min($quota, 255))])->save();
    }

    // --- Roles ---

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isEditor(): bool
    {
        return $this->role === UserRole::Editor;
    }


    public function hasRoleAtLeast(UserRole $role): bool
    {
        return $this->role?->atLeast($role) ?? false;
    }

    // --- Obras para adultos (.claude/plans/ultimate/09-contenido-adultos.md) ---

    /**
     * Regla única: si puede ver las obras para adultos (Work::visibleTo y los demás scopes).
     * Administrador, siempre. Los demás, con la función encendida y 18 años según su fecha de nacimiento:
     * el acceso se abre solo el día que los cumple y se recalcula al cambiar la fecha.
     */
    public function canSeeAdultContent(): bool
    {
        return $this->adultAccess()->allowed();
    }

    public function adultAccess(): AdultAccess
    {
        return match (true) {
            $this->isAdmin()                         => AdultAccess::Allowed,
            ! config('content.adult_enabled')        => AdultAccess::Disabled,
            $this->birth_date === null               => AdultAccess::Missing,
            // Mismo cálculo que BirthDate: cumple los 18 el día de su cumpleaños, no antes
            $this->birth_date->gt(today()->subYearsNoOverflow((int) config('content.adult_age'))) => AdultAccess::Minor,
            default                                  => AdultAccess::Allowed,
        };
    }

    /** La misma, también para invitados */
    public static function adultAccessOf(?self $user): AdultAccess
    {
        return match (true) {
            $user !== null                    => $user->adultAccess(),
            ! config('content.adult_enabled') => AdultAccess::Disabled,
            default                           => AdultAccess::Guest,
        };
    }

    public static function canSeeAdult(?self $user): bool
    {
        return static::adultAccessOf($user)->allowed();
    }

    // --- Baneo ---

    public function isBanned(): bool
    {
        return BannedUser::isBanned($this->email, null);
    }

    // --- Scopes ---

    public function scopeEditors(Builder $query): Builder
    {
        return $query->where('role', UserRole::Editor);
    }

    /** Primer administrador de la web: a él se asocia el contenido del sitio (páginas, políticas, biografías) */
    public static function primaryAdmin(): ?self
    {
        return static::admins()->oldest('id')->first();
    }

    /** El mismo, para los seeders: sin administrador no pueden continuar */
    public static function primaryAdminOrFail(): self
    {
        return static::primaryAdmin()
            ?? throw new \RuntimeException('No hay ningún administrador. Créalo antes con: php artisan app:create-user');
    }

    public function scopeAdmins(Builder $query): Builder
    {
        return $query->where('role', UserRole::Admin);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'  . addcslashes($term, '%_\\') . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('name', 'like', $like);
        });
    }

    /**
     * Path de contenido relativo al usuario
     */
    public function path(string $code)
    {
        return 'blog/' . $this->uuid . '/' . $code . '/';
    }
}
