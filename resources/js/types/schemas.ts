/** OBJETO Zod */
import { z } from 'zod';
import { REPORT_REASONS } from '@/constants/reports-constants';
import { IMAGE_TYPES, isHttpUrl, msg, zConsent, zFile, zList, zOptionalInteger, zOptionalString, zOptionalText, zOptionalTranslatable, zText, zTranslatable, zTranslatableWithDefault } from '@/lib/schema-messages';

/**
 * Schema de Categoria
 */
export const CategorySchema = z.enum(['literatura', 'animemanga']);
export const MediumSchema = z.enum(["libro", "poema", "novela_ligera", "novela", "anime", "manga", "pelicula", "novela_visual", "novela_web"]);

/**
 * Post. Límites = StorePostRequest. Los mensajes son genéricos (lib/schema-messages):
 * un campo nuevo se construye con zText / zList / zFiles, sin crear mensajes.
 */
/*
export const PostSchema = z.object({
    title: zText(2, 255),
    web_title: z.string().max(255, msg('max_chars', { n: 255 })).optional(),
    tags: zList(zText(2, 50), 1, 10),
    category: categorySchema,
    author: zText(2, 255),
    publish_date: z.string().optional(),
    description: z.string().optional(),
    featured: z.boolean().default(false),
    cover: zFiles({ maxMB: 5, types: IMAGE_TYPES }),
    cover_card: zFiles({ maxMB: 5, types: IMAGE_TYPES }),
    content: zFiles({ maxMB: 5, ext: 'md', types: ['text/markdown', 'text/plain', ''] }),
    images: zFiles({ maxMB: 5, types: IMAGE_TYPES }),
});

*/

/** Detalle numérico opcional: entero de 1 a 99999 (WorkDetails::rules) */
const zDetailNumber = z.string().trim().optional()
    .refine((v) => !v || /^\d+$/.test(v), msg('integer'))
    .refine((v) => !v || !/^\d+$/.test(v) || (Number(v) >= 1 && Number(v) <= 99999), msg('between', { min: 1, max: 99999 }));

/** Enlace de una obra (WorkLink): solo https */
const WorkLinkSchema = z.object({
    label: zText(1, 60),
    url: zText(1, 500).refine((v) => /^https:\/\/[^\s/]+\.[^\s]+$/i.test(v), msg('url_https')),
});

export const WorkSchema = z.object({
    title: zTranslatableWithDefault(2, 255),
    // Un solo valor, siempre la forma inglesa (AOT): no es traducible
    abbreviation: zOptionalString(2, 15),
    // Títulos alternativos, sin idioma: «Shingeki no Kyojin», «SnK», «進撃の巨人». El servidor quita repetidos
    synonyms: zList(zText(1, 150), 0, 30),
    // Opcionales. El formulario solo enseña los del medio elegido; el servidor descarta los demás
    details: z.object({
        seasons: zDetailNumber,
        episodes: zDetailNumber,
        volumes: zDetailNumber,
        chapters: zDetailNumber,
        duration: zDetailNumber,
        pages: zDetailNumber,
        studio: z.string().trim().max(100, msg('max_chars', { n: 100 })).optional(),
        developer: z.string().trim().max(100, msg('max_chars', { n: 100 })).optional(),
        state: z.string().optional(),
    }).optional(),
    links: zList(WorkLinkSchema, 0, 5)
        .refine((links) => new Set(links.map((l) => l.url)).size === links.length, msg('duplicate_items')),
    category: CategorySchema,
    publish_date: zOptionalText,
    // Serie que ya existe; null = ninguna. Se crean en el taller (SeriesSchema)
    series_id: z.number().int().positive().nullish(),
    // Para mayores de 18. Marcarla, cualquier editor; desmarcarla, solo un administrador (lo comprueba el servidor)
    is_adult: z.boolean().optional(),
    sinopsi: zOptionalTranslatable(50),
    medium: MediumSchema,
    // Ids de autores (uno o varios, sin repetir); el backend los enlaza con sync()
    authors: zList(z.number().int().positive(), 1, 10)
        .refine((ids) => new Set(ids).size === ids.length, msg('duplicate_items')),
    // Archivo de portada: va a la colección de media "cover". `cover_url` es la URL ya guardada (solo lectura)
    cover: zFile({ maxMB: 5, types: IMAGE_TYPES }),
    // Ids de tags existentes (Tag::all()); el backend las enlaza con sync()
    tags: zList(z.number().int().positive(), 1, 10),
    // Solo al crear: no es la misma que las fichas parecidas que encontró el servidor
    confirm_duplicate: z.boolean().optional(),
    // Checkbox de condiciones: lo hace obligatorio cada formulario (withConsent)
    accept_terms: zConsent(),
})

export type CreateWorkOutput = z.output<typeof WorkSchema>
export type CreateWorkInput = z.input<typeof WorkSchema>

/**
 * Confirmar una obra de una API externa (ImportExternalWork): el resto de datos los vuelve a leer
 * el servidor de la fuente, nunca del formulario.
 */
export const ExternalImportSchema = z.object({
    // Número o, en VNDB, «v2002»
    id: z.union([z.number().int().positive(), z.string().regex(/^v\d+$/)]),
    category: CategorySchema,
    medium: MediumSchema,
    // Opcionales: se eligen de los títulos alternativos. "" = ninguno
    title_es: z.string().optional(),
    abbreviation: z.string().optional(),
    confirm_duplicate: z.boolean().optional(),
    accept_terms: zConsent(),
})

export type ExternalImportOutput = z.output<typeof ExternalImportSchema>
export type ExternalImportInput = z.input<typeof ExternalImportSchema>

/**
 * Confirmar un CSV de obras (ImportWorkCsv): solo el token de la vista previa.
 * Lo que se crea lo guarda el servidor; el navegador no reenvía las filas.
 */
export const WorkCsvImportSchema = z.object({
    token: z.string().uuid(),
    confirm_duplicate: z.boolean().optional(),
    accept_terms: zConsent(),
})

export type WorkCsvImportOutput = z.output<typeof WorkCsvImportSchema>
export type WorkCsvImportInput = z.input<typeof WorkCsvImportSchema>

export const TagSchema = z.object({
    name: zTranslatableWithDefault(2, 100),
    accept_terms: zConsent(),
});

export type CreateTagOutput = z.output<typeof TagSchema>
export type CreateTagInput = z.input<typeof TagSchema>

/**
 * Cita (backoffice): texto libre, no ligada a works. Límites = Quote::QUOTE_* / SOURCE_* del backend.
 * quote: basta con un idioma (required_without en StoreQuote).
 */
export const QuoteSchema = z.object({
    quote: zTranslatable(5, 1000),
    source_title: zText(2, 150),
    source_author: zText(2, 150),
});

export type QuoteOutput = z.output<typeof QuoteSchema>
export type QuoteInput = z.input<typeof QuoteSchema>

/**
 * Series del taller. Sin `universe`, una sola serie; con él, varias dentro. Límites = ValidatesSeriesForm.
 * `id`: series que ya existen; las nuevas van sin él.
 */
export const SeriesSchema = z.object({
    universe: zOptionalString(2, 150),
    universe_cover: zFile({ maxMB: 5, types: IMAGE_TYPES }),
    series: zList(z.object({
        id: z.number().int().positive().optional(),
        name: z.string().trim().min(2, msg('min_chars', { n: 2 })).max(150, msg('max_chars', { n: 150 })),
        cover: zFile({ maxMB: 5, types: IMAGE_TYPES }),
        works: zList(z.number().int().positive(), 0, 100),
    }), 1, 20),
    accept_terms: zConsent(),
}).refine((v) => Boolean(v.universe) || v.series.length === 1, { path: ['universe'], message: msg('needs_universe') });

export type SeriesOutput = z.output<typeof SeriesSchema>
export type SeriesInput = z.input<typeof SeriesSchema>

/** Contextos de consent_terms (enum ConsentContext del backend) */
export const ConsentContextSchema = z.enum(['post_create', 'entity_contribution']);

/**
 * Término de las condiciones de uso. Solo administradores: no lleva accept_terms.
 * Límites iguales que StoreConsentTerm.
 */
export const ConsentTermSchema = z.object({
    context: ConsentContextSchema,
    // Obligatorio en al menos un idioma (columna JSON no nula)
    body: zTranslatable(10, 2000),
    // Orden dentro de su contexto; vacío → 0 en el servidor
    position: zOptionalInteger(0, 65535),
    active: z.boolean(),
})

export type CreateConsentTermOutput = z.output<typeof ConsentTermSchema>
export type CreateConsentTermInput = z.input<typeof ConsentTermSchema>

export const AuthorSchema = z.object({
    // La identidad no se traduce
    name: zOptionalString(2, 150),
    last_name: zOptionalString(2, 150),
    pseudonym: zOptionalString(2, 150),
    // Negativo = a. C. Mismos límites que AuthorFilterRequest
    birth_year: zOptionalInteger(-1000, new Date().getFullYear()),
    // Opcional en los dos idiomas, como la sinopsis de las obras
    description: zOptionalTranslatable(50),
    // Archivo de la foto: va a la colección de media "profile". `profile_url` es la URL ya guardada (solo lectura)
    profile: zFile({ maxMB: 5, types: IMAGE_TYPES }),
    // Ids de obras, sin repetir. Puede ir vacía: Work exige un autor, así que el autor se crea antes
    works: zList(z.number().int().positive(), 0, 100)
        .refine((ids) => new Set(ids).size === ids.length, msg('duplicate_items')),
    // Solo al crear: no es la misma que las fichas parecidas que encontró el servidor
    confirm_duplicate: z.boolean().optional(),
    accept_terms: zConsent(),
})
    // Misma regla que authors_identity_check en la BD
    .refine((a) => Boolean(a.name || a.last_name || a.pseudonym), { path: ['name'], message: msg('one_identity') })

export type CreateAuthorOutput = z.output<typeof AuthorSchema>
export type CreateAuthorInput = z.input<typeof AuthorSchema>

const MEDIA_IMAGE = { maxMB: 5, types: IMAGE_TYPES }

/** Editar imagen: todo es opcional; sin archivo se mantiene la imagen actual */
export const MediaEditSchema = z.object({
    image: zFile(MEDIA_IMAGE),
    // Ni el nombre ni los créditos se traducen. Un carácter es válido: hay nombres de artista de una letra
    name: zOptionalString(1, 255),
    // Texto alternativo { es, en }: cualquiera de los dos idiomas puede faltar
    alt: zOptionalTranslatable(1, 255),
    // Mismos límites que Media::creditRules(). Sin artista, el servidor ignora social
    credit: z.object({
        artist: zOptionalString(1, 120),
        social: zOptionalString(1, 255),
    }),
    accept_terms: zConsent(),
})

/** Subir una imagen (a la mediateca o desde el editor de un post): igual que editar, pero con el archivo obligatorio */
export const MediaCreateSchema = MediaEditSchema.extend({
    image: zFile(MEDIA_IMAGE).refine((file) => file !== undefined, msg('required')),
})

// Ambos schemas comparten tipos: solo cambia qué es obligatorio
export type CreateMediaOutput = z.output<typeof MediaEditSchema>
export type CreateMediaInput = z.input<typeof MediaEditSchema>


/**
 * Reclamación de un post (forms/claim). Solo se envía: no hay edición.
 * Mismos límites que StoreClaim. Con sesión el servidor usa siempre el email de la cuenta.
 */
/** Qué se reclama (App\Enums\ClaimTarget) */
export const CLAIM_TARGETS = ['post', 'work', 'url'] as const

export const ClaimSchema = z.object({
    target: z.enum(CLAIM_TARGETS),
    // 0 = aún sin elegir. Solo cuenta el del tipo elegido (superRefine)
    post_id: z.number().int().nonnegative(),
    work_id: z.number().int().nonnegative(),
    // Página de esta web; el servidor comprueba que es nuestra
    target_url: z.string().trim().max(255, msg('max_chars', { n: 255 })),
    // Declaración de buena fe (DSA, art. 16): siempre obligatoria
    good_faith: z.boolean().refine((v) => v, msg('good_faith')),
    name: zText(2, 150),
    email: z.string().trim().max(255, msg('max_chars', { n: 255 })).pipe(z.email(msg('email'))),
    message: zText(30, 5000),
    // useFieldArray necesita objetos: al enviar se aplana a string[]
    proofs: zList(
        z.object({ url: z.string().trim().max(255, msg('max_chars', { n: 255 })).refine(isHttpUrl, msg('url')) }),
        1, 5,
    )
        .refine((list) => new Set(list.map((p) => p.url)).size === list.length, msg('duplicate_items'))
        .transform((list) => list.map((p) => p.url)),
    // Ids de imágenes de la galería del post
    media: zList(z.number().int().positive(), 0, 50),
}).superRefine((claim, ctx) => {
    if (claim.target === 'post' && !claim.post_id) ctx.addIssue({ code: 'custom', path: ['post_id'], message: msg('required') })
    if (claim.target === 'work' && !claim.work_id) ctx.addIssue({ code: 'custom', path: ['work_id'], message: msg('required') })
    if (claim.target === 'url' && !isHttpUrl(claim.target_url)) ctx.addIssue({ code: 'custom', path: ['target_url'], message: msg(claim.target_url ? 'url' : 'required') })
})

export type CreateClaimOutput = z.output<typeof ClaimSchema>
export type CreateClaimInput = z.input<typeof ClaimSchema>


/**
 * Reporte de moderación de un post (works/show/reports). Mismos límites que StoreReport.
 */
export const ReportSchema = z.object({
    reason: z.enum(REPORT_REASONS, { error: msg('required') }),
    message: zText(10, 2000),
    // Ids de imágenes de la galería del post (opcional)
    media: zList(z.number().int().positive(), 0, 50),
})

export type CreateReportOutput = z.output<typeof ReportSchema>
export type CreateReportInput = z.input<typeof ReportSchema>
