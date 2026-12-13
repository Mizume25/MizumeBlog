/** OBJETO Zod */
import { z } from 'zod';
import { REPORT_REASONS } from '@/constants/reports-constants';
import { IMAGE_TYPES, isHttpUrl, msg, zConsent, zFile, zList, zOptionalInteger, zOptionalString, zOptionalText, zOptionalTranslatable, zText, zTranslatable, zTranslatableWithDefault } from '@/lib/schema-messages';

/**
 * Schema de Categoria
 */
export const CategorySchema = z.enum(['literatura', 'animemanga']);
export const MediumSchema = z.enum(["libro", "poema", "novela_ligera", "novela", "anime", "manga", "pelicula"]);

/**
 * Schema de artwork
 */
/*
const artworkSchema = z.object({
    id: z.number().nullable().optional(),
    title: z.string().min(2, 'Mínimo debe haber un nombre'),
    code: z.string().optional(),
});

export const PostSchema = z.object({
    works: z.array(artworkSchema).optional(),
    title: z.string().min(2, 'Necesitas un título mínimo'),
    web_title: z.string().optional(),
    tags: z.array(z.string()).min(1, 'Selecciona al menos un género'),
    category: categorySchema,
    author: z.string().min(2, 'Necesitas Establecer a un autor'),
    publish_date: z.string().optional(),
    description: z.string().optional(),
    featured: z.boolean().default(false),
    cover: z
        .instanceof(FileList)
        .refine((files) => files.length === 0 || files[0]?.size <= MAX_SIZE, 'Máximo 5MB')
        .refine((files) => files.length === 0 || VALID_TYPES.includes(files[0]?.type), 'Formato no válido')
        .optional(),
    cover_card: z
        .instanceof(FileList)
        .refine((files) => files.length === 0 || files[0]?.size <= MAX_SIZE, 'Máximo 5MB')
        .refine((files) => files.length === 0 || VALID_TYPES.includes(files[0]?.type), 'Formato no válido')
        .optional(),
    content: z
        .instanceof(FileList)
        .optional()
        .refine((files) => !files || files.length === 0 || files[0].name.endsWith('.md'), {
            message: 'El archivo debe tener extensión .md',
        })
        .refine((files) => !files || files.length === 0 || files[0].size <= 5 * 1024 * 1024, {
            message: 'El archivo no puede superar 5MB',
        })
        .refine((files) => !files || files.length === 0 || ['text/markdown', '', 'text/plain'].includes(files[0].type), {
            message: 'Tipo de archivo no válido',
        }),
    images: z
        .instanceof(FileList)
        .refine((files) => Array.from(files).every((file) => file.size <= MAX_SIZE), 'Cada imagen debe pesar máximo 5MB')
        .refine((files) => Array.from(files).every((file) => VALID_TYPES.includes(file.type)), 'Formato inválido en una o más imágenes')
        .optional(),
});

export type CreatePostSchemaOutput = z.output<typeof PostSchema>;
export type CreatePostSchemaInput = z.input<typeof PostSchema>;

export const PhotoSchema = z.object({
    num: z.number().optional(),
    name: z.string().min(1, 'Debe tener un nombre'),
    alt: z.string().min(5,'Debe ser descriptivo'),
});

export const ArtworkSchema = z.object({
    title: z.string({ message: 'El título es obligatorio'}).min(3, 'Debe escribir un título'),
    images: z
        .instanceof(FileList)
        .refine((files) => Array.from(files).every((file) => file.size <= MAX_SIZE), 'Cada imagen debe pesar máximo 5MB')
        .refine((files) => Array.from(files).every((file) => VALID_TYPES.includes(file.type)), 'Formato inválido en una o más imágenes')
        .optional(),
    photos: z.array(PhotoSchema)
})

export type CreateArtworkSchemaOutput = z.output<typeof ArtworkSchema>;
export type CreateArtworktSchemaInput = z.input<typeof ArtworkSchema>;

*/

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

export const WorkSchema = z.object({
    title: zTranslatableWithDefault(2, 255),
    // Un solo valor, siempre la forma inglesa (AOT): no es traducible
    abbreviation: zOptionalString(2, 15),
    category: CategorySchema,
    publish_date: zOptionalText,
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
    // Obligatoria en al menos un idioma (columna JSON no nula)
    description: zTranslatable(50),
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
export const ClaimSchema = z.object({
    // 0 = aún sin elegir
    post_id: z.number().int().positive(msg('required')),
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
