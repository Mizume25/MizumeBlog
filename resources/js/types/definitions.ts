/**
 * @fileoverview Tipados de la base de datos
 */

import { Nodo } from "@/services/MarkdownService";

/**
 * @enum Category
 * Categorias de la pagina
 */
export type Category = 'literatura' | 'animemanga';

/**
 * @enum Medium
 * Medios de cada obra
 */
export type Medium = "libro" | "poema" | "novela_ligera" | "novela" | "anime" | "manga" | "pelicula" | "novela_visual" | "novela_web"


/**
 * @enum ReportSatatus
 * Categorias de la pagina
 */
export type ReportSatatus = "pending" | "resolved" | "rejected"

/**
 * @enum ReportSatatus
 * Categorias de la pagina
 */
export type PermissionsSatatus = "denied" | "accepted" | "pending" | "expired" | "used"


/**
 * @enum UserType
 * Tipos de Usuario
 */
export type UserType = "admin" | "editor" | "user" | "guest"

/**
 * @enum PostType
 * Tipos de post (posts.type)
 */
export type PostType = "article" | "legality" | "community" | "policies"

/**
 * @enum ConsentContext
 * Formularios donde se pide un término (consent_terms.context)
 */
export type ConsentContext = "post_create" | "entity_contribution"

/**
 * @type ConsentTerm
 * Término de las condiciones de uso (checkbox de los formularios)
 * body: traducible, llega ya resuelto al idioma actual
 */
export type ConsentTermRecord = {
    id: number,
    context: ConsentContext,
    body: string,
    /** Orden dentro de su contexto */
    position: number,
    active: boolean,
    /** "Y-m-d" */
    updated_at: string | null,
}

/** ConsentTerm para el formulario de edición: body llega con todas sus traducciones */
export type ConsentTermEditRecord = Omit<ConsentTermRecord, 'body' | 'updated_at'> & {
    body: { es?: string | null, en?: string | null }
}

/**
 * @enum ArticleType
 * Destino de un article: se deduce de posts.work_id / posts.author_id (no es columna)
 */
export type ArticleType = "work" | "author"

/**
 * @enum EntityStatus
 * Moderación de una ficha de la comunidad (Work, Author, Tag): pending = sin moderar (UnmoderatedNotice)
 */
export type EntityStatus = "pending" | "verified"

/**
 * @enum Locale
 * Idiomas disponibles (config app.available_locales)
 */
export type Locale = "es" | "en"

/**
 * Todas las traducciones de un campo traducible.
 *
 * Las vistas públicas NUNCA reciben esto: el backend resuelve el idioma y manda
 * el campo como texto (title = "valor"). Solo los formularios de edición lo piden
 * explícitamente (getTranslations / append('translations')).
 */
export type Translations = Partial<Record<Locale, string>>

/**
 * Entidad cargada para un formulario de edición con $model->append('translations'):
 * los campos siguen llegando como texto y además `translations` trae { campo: { es, en } }.
 * @example type WorkEdit = WithTranslations<Work, 'title' | 'sinopsi'>
 */
export type WithTranslations<T, K extends keyof T & string> = T & {
    translations: Record<K, Translations>
}

/**
 * Todos los campos comparten estas propieaddes
 * @type field
 */
export type Field = {
    id: number;
    created_at: string;
    updated_at: string;
};

/**
 * Entidades con borrado suave (works, authors, tags, posts)
 * @type SoftDeletes
 */
export type SoftDeletes = {
    deleted_at: string | null;
};


/**
 * @type User
 * Interfaz de usuario
 */
export type User = Field & {
    id: number
    name: string
    email: string
    role: string
    avatar: string
    uuid: string
    /** Destacados propios permitidos (lo fija el admin) */
    featured_quota: number
};

/**
 * @type Media
 * Interfaz de media
 */
export type Media = Field & {
    model_type: string
    model_id: number
    collection_name: string
    name: string
    file_name: string
    mime_type: string | null
    disk: string
    conversions_disk: string | null
    size: number
    custom_properties: Record<string, unknown>
    generated_conversions: Record<string, boolean>
    responsive_images: Record<string, unknown>
    order_column: number | null
    original_url: string
    preview_url?: string
    /** Créditos del artista (custom_properties.credit); null si la imagen no tiene artista */
    credit: MediaCredit | null
    /** false = portada o foto que ningún administrador ha revisado todavía */
    moderated: boolean
    /** Solo en la mediateca del taller: lo que el usuario puede hacer con ella (MediaPolicy) */
    can_update?: boolean
    can_delete?: boolean
}

/**
 * @type MediaCredit
 * Créditos de una imagen. social es texto libre (@usuario, nombre de la red, URL...).
 * Para enlazar usa SIEMPRE social_url: solo viene si social es una URL http(s).
 */
export type MediaCredit = {
    artist: string
    social: string | null
    social_url: string | null
}

/**
 * @type Tags
 * interfaz de tags
 * name: traducible, llega ya resuelto al idioma actual
 */
export type Tag = Field & SoftDeletes & { name: string, status: EntityStatus };


/** Estado de una obra (App\Enums\MediumState) */
export type MediumState = 'ongoing' | 'onhiatus' | 'completed' | 'cancelled'

/** Detalles posibles: cada medio tiene los suyos (App\DTO\WorkDetails) */
export type WorkDetailField = 'seasons' | 'episodes' | 'studio' | 'volumes' | 'chapters' | 'developer' | 'duration' | 'pages' | 'state'
export type WorkDetails = Partial<Record<WorkDetailField, string | number>>

export type WorkLink = { label: string, url: string }

/**
 * @type Work
 * interfaz de work (ficha neutra de la comunidad)
 * title / sinopsi: traducibles, llegan ya resueltos al idioma actual
 */
export type Work = Field & SoftDeletes & {
    title: string,
    slug: string,
    abbreviation: string | null,
    /** Títulos alternativos, sin idioma («Shingeki no Kyojin», «SnK»). [] si no tiene */
    synonyms: string[],
    /** Según su medio (DETAILS_BY_MEDIUM). [] si no tiene */
    details: WorkDetails | [],
    /** Wikipedia y páginas oficiales, siempre https */
    links: WorkLink[],
    category: Category,
    publish_date: string | null,
    sinopsi: string,
    medium: Medium,
    cover_url: string | null,
    status: EntityStatus,
    /** Cuándo pasó a verified (ISO); null = sin verificar */
    verified_at: string | null,
    /** Atribución: NO da permisos sobre la ficha */
    created_by: number | null,
    /** Curación de la home (admin): null = no sale en la home */
    home_at: string | null,
    home_order: number | null,
    /** Para mayores de 18: solo la reciben quienes pueden verla (y en la home nunca) */
    is_adult: boolean,
}

/**
 * @type Author
 * interfaz de Autor (ficha neutra de una persona real)
 * description: traducible y opcional, llega ya resuelta al idioma actual (vacía si no tiene)
 */
export type Author = Field & SoftDeletes & {
    name: string | null,
    last_name: string | null,
    pseudonym: string | null,
    birth_year: number | null,
    description: string,
    profile_url: string | null,
    slug: string,
    status: EntityStatus,
    verified_at: string | null,
    created_by: number | null,
    /** Tiene obras para adultos y quien mira no puede abrir su ficha: el nombre va sin enlace (Author::withRestriction) */
    restricted?: boolean | number,
}


/**
 *  @type Comentarios
 * Propiedades de Comentarios
 */
export type Comment = Field & {
    description: string;
    publish_date: string;
    user_id: number;
    post_id: number;
    parent_id: number;
};

/**
 *  @type Post
 * Propiedades de Post
 * title / description: traducibles, llegan ya resueltos al idioma actual
 *
 * Un article pertenece a UN work (work_id) o a UN author (author_id), nunca a ambos.
 */
export type Post = Field & SoftDeletes & {
    title: string,
    publish_date: string | null,
    description: string | null,
    type: PostType,
    code: string | null,
    user_id: number,
    work_id: number | null,
    author_id: number | null,
    /** Calculado en el backend a partir de work_id / author_id; null si no es article */
    article_type: ArticleType | null,
    /** Destacado si no es null */
    featured_at: string | null,
    /** Por qué está oculto; solo llega a las listas del taller. moderation = retirado por un administrador */
    hidden_reason?: "author_left" | "banned" | "account_deletion" | "moderation" | null,
}

/**
 * @type Report
 * Propiedades de Report
 */
export type Report = Field & {
    message: string,
    status: ReportSatatus,
    resolved_by: string | null,
    user_id: string | null,
}

/**
 * @type Ban
 * Propiedades de BannedUser
 */
export type Ban = Field & {
    email: string,
    ip_address: string,
    reason: string,
    user_id: number
}

/**
 * @type Violation
 */
export type Violation = Field & {
    action: string,
    attempts_count: number,
    post_id: number | null,
    user_id: number
}

/**
 * @type REQUESTS_PERMISSIONS
 * Interfaz de REQUESTS_PERMISSIONS
 */
export type Permissions = Field & {
    message: string,
    status: PermissionsSatatus,
    granted_at: string | null,
    access_expires_at: string | null,
    requested_at: string | null,
    granted_by: number,
    user_id: number,
    post_id: number,
}

/**
 * @enum RevisionAction / RevisionStatus / RevisionSource
 * Tickets de cambios en las fichas de la comunidad (entity_revisions)
 */
export type RevisionAction = "create" | "update" | "delete" | "restore"
export type RevisionStatus = "pending" | "approved" | "rejected"
export type RevisionSource = "user" | "moderator" | "system"

/** Entidades revisables (alias del morphMap del backend) */
export type RevisableType = "work" | "author" | "tag" | "series" | "media"

/**
 * Diff de una revisión: solo los campos que cambian.
 * Los traducibles van por idioma ("sinopsi.en"); las relaciones como arrays de ids ("authors", "tags").
 */
export type RevisionChanges = Record<string, { old: unknown, new: unknown }>

/**
 * @type EntityRevision
 * El cambio ya está aplicado. pending = sin revisar · approved = revisado (se purga a las 24 h)
 */
export type EntityRevision = Field & {
    revisable_type: RevisableType,
    revisable_id: number,
    action: RevisionAction,
    changes: RevisionChanges,
    reason: string | null,
    status: RevisionStatus,
    source: RevisionSource,
    /** Alertas automáticas de AnalyzeRevision */
    flags: Record<string, unknown> | null,
    user_id: number | null,
    reviewed_by: number | null,
    reviewed_at: string | null,
    review_note: string | null,
    /** Revisión que esta deshace */
    reverts_id: number | null,
}

// -- Tipados customizados

/**
 * Post con relaciones. work / author solo vienen si el backend los carga
 * (y son null cuando el post no es de ese tipo).
 */
export type PostRecord = Post & {
    user: User,
    /** Idiomas con contenido (MarkdownService::locales). Solo en las listas que lo calculan */
    locales?: PostLocales
    work?: WorkRecord | null
    author?: Author | null
    comments: CommentRecord[]
}

export type EntityRevisionRecord = EntityRevision & {
    user: User | null,
    reviewer: User | null,
    revisable: Work | Author | Tag | Media | null,
}


export type WorkRecord = Work & {
    media: Media[]
    tags: Tag[],
    authors: Author[]
    /** Solo en la ficha pública (works.show): crédito de la portada, p. ej. la fuente de la que se importó */
    cover_credit?: MediaCredit | null
    /** Solo en la ficha pública: la fuente de la que se importó, con enlace a su ficha */
    external_source?: { name: string, url: string | null, license?: { name: string, url: string } | null } | null
    /** Solo en la ficha pública: su serie y, si la hay, el universo que la contiene. [] si no tiene */
    groups?: SeriesGroup[]
}

/** Serie o universo de una obra, con lo que contiene (Series::groupsOf) */
export type SeriesGroup = {
    id: number
    name: string
    cover_url: string | null
    /** Obras directas en total: works trae solo las primeras */
    total: number
    works: { id: number, slug: string, title: string, medium: Medium, year: number | null }[]
    /** Otras series dentro del universo */
    series: { id: number, name: string, total: number }[]
}

/** Serie que se puede elegir; parent: su universo */
export type SeriesOption = { id: number, name: string, parent: string | null }

/** Opción del filtro de obras: aquí también salen los universos */
export type SeriesFilterOption = SeriesOption & { universe: boolean }

/** Work para el formulario de edición: title y sinopsi llegan con todas sus traducciones. */
export type WorkEditRecord = Omit<WorkRecord, 'title' | 'sinopsi'> & {
    series_id: number | null
    title: Translations
    sinopsi: Translations
}


/** Obra para la galería del formulario de autores: solo lo que se pinta */
/**
 * Textos importados que el editor no cambia (ExternalReference::locked_fields): ["sinopsi.en"].
 * null si la ficha no se importó o quien edita es administrador.
 */
export type ImportedTexts = {
    fields: string[]
    /** «Hardcover» */
    source: string
    url: string | null
} | null

export type WorkLocal = Pick<Work, 'id' | 'title' | 'medium' | 'cover_url' | 'synonyms'> & {
    abbreviation: string | null
    series_id: number | null
}

/** Author para el formulario de edición: description llega con todas sus traducciones. */
export type AuthorEditRecord = Omit<Author, 'description'> & {
    description: Translations
    /** Ids de las obras asociadas */
    works: number[]
}

/** Imagen para el formulario de edición: alt llega con todas sus traducciones ({} si no tiene) */
export type MediaEditRecord = Pick<Media, 'name' | 'original_url' | 'credit'> & {
    id: number
    alt: { es?: string | null, en?: string | null }
    moderated: boolean
    /** De la galería de un post: su nombre no se puede cambiar */
    is_gallery: boolean
}

/** Tag para el fomrulario de edicion */
export type TagEditRecord = Omit<Tag, 'name'> & {
    name: Translations
}

export type Reply = Comment & {
    user: User;
};

export type CommentRecord = Comment & {
    replies: Reply[];
    user: User;
    post?: Post;
};




export type Paginated<T> = {
    data: T[]
    current_page: number
    last_page: number
    per_page: number
    total: number
    prev_page_url: string | null
    next_page_url: string | null
    links: { url: string | null; label: string; active: boolean }[]
}


/**
 * Maquetación de un post (prop `build` de la página works/show/post):
 * markdown completo, índice jerárquico y número de secciones ##
 */
export type PostBuild = {
    content: string,
    index: Nodo[],
    sections: number,
}  

/**
 * Contenido editable de un post (prop `source`, solo para su autor).
 * Las imágenes que faltan siguen como media:clave; en PostBuild son un aviso.
 */
/** A quién va dirigida una política (App\Enums\PolicyAudience) */
export type PolicyAudience = 'users' | 'editors'

export type PostSource = {
    content: string,
    /** Idioma en el que se guardará */
    locale: 'es' | 'en',
    /** Aún no existe en este idioma: el texto cargado es el de otro (fallback_locale) */
    is_fallback: boolean,
    /** Idioma del texto cargado cuando is_fallback */
    fallback_locale: 'es' | 'en' | null,
    /** Huella del archivo; se envía al guardar para detectar conflictos */
    version: string,
    /** Límite de una petición (post_max_size); 0 = sin límite */
    max_bytes: number,
}

export type MediaItem = {
  id: number
  url: string
  alt: string
  credit: { artist: string; social_url: string | null } | null
  source: { type: 'work' | 'author' | 'post'; title: string }
}

/** Idiomas en los que un post tiene contenido: { es: true, en: false } */
export type PostLocales = Record<'es' | 'en', boolean>
