/**
 * @fileoverview Types de post
 */

import { msg, zConsent, zFile, zOptionalText, zOptionalTranslatable, zTranslatable } from "@/lib/schema-messages";

/** Tipos MIME aceptados para el .md ('' = el navegador no lo detecta, p. ej. en Windows) */
export const MARKDOWN_TYPES = ['text/markdown', 'text/x-markdown', 'text/plain', '']
import { Author, Paginated, PolicyAudience, PostLocales, PostType, SeriesFilterOption, Tag, WorkRecord } from "@/types/definitions";
import { PostGalleryMedia, zGalleryItems } from "@/types/custom/post-gallery-types";
import { z } from "zod";

/**
 * Props que la página de crear recibe de Inertia.
 * Las tres son Inertia::optional: solo llegan cuando el diálogo de obra o de autor las pide (partial reload).
 */
export interface PostProps {
    works?: Paginated<WorkRecord>
    workTags?: Tag[]
    workSeries?: SeriesFilterOption[]
    authors?: Paginated<Author>
    /** Post::MIN_PUBLISH_LENGTH: caracteres de texto para poder publicar */
    minPublishLength: number
}

/**
 * Schema del formulario (post-form). Si lo comparten otras vistas, muévelo a types/schemas.ts
 * Un artículo es de UNA obra o de UN autor, nunca de ambos (igual que el CHECK de la tabla posts).
 */
/**
 * Base común. Sin tema (work / author): la usan los posts que no son artículo
 * (legality, policies, community), que no tienen obra ni autor.
 */
export const StandalonePostSchema = z.object({
    // Traducibles { es, en }: obligatorio al menos en un idioma / opcional
    title: zTranslatable(2, 255),
    description: zOptionalTranslatable(10, 500),
    // Vacío = borrador; fecha futura = programado
    publish_date: zOptionalText,
    // Contenido: estrictamente .md (Windows no da tipo MIME al .md: se admite ''). Sin archivo se conserva el actual
    content: zFile({ maxMB: 5, ext: 'md', types: MARKDOWN_TYPES }),
    // Idioma en el que se guarda el .md (content.md / content_en.md); sin .md, el del contenido de partida
    content_locale: z.enum(['es', 'en']),
    // Gestor de imágenes (PostGalleryManager): la galería final, en orden
    images: zGalleryItems,
    work_id: z.number().int().nullable(),
    author_id: z.number().int().nullable(),
    // Solo políticas (PolicySchema); en el resto no se envía
    audience: z.enum(['users', 'editors']).nullish(),
    // Condiciones de post_create: se piden en cada post (withConsent en post-form)
    accept_terms: zConsent(),
})

/** Política: el público es obligatorio */
export const PolicySchema = StandalonePostSchema
    .refine((p) => Boolean(p.audience), { path: ['audience'], message: msg('required') });

/** Artículo: exactamente uno de work_id / author_id */
export const PostSchema = StandalonePostSchema
    .refine((p) => (p.work_id === null) !== (p.author_id === null), { path: ['work_id'], message: msg('one_article') });

/** Post que recibe la página de editar (PostController::edit) */
export interface PostEditRecord {
    id: number
    /** Todas las traducciones: el formulario edita ambos idiomas */
    title: { es?: string | null, en?: string | null }
    description: { es?: string | null, en?: string | null }
    /** "Y-m-d" o null (borrador) */
    publish_date: string | null
    type: PostType
    /** Solo políticas */
    audience: PolicyAudience | null
    /** Vista pública (Post::showUrl). null = aún no se puede ver (artículo sin publicar) */
    show_url: string | null
    work_id: number | null
    author_id: number | null
    work: WorkRecord | null
    author: Author | null
    /** Galería en su orden: punto de partida del gestor de imágenes */
    gallery: PostGalleryMedia[]
    /** Idiomas con contenido */
    locales: PostLocales
    /** Caracteres de texto del idioma más completo (MarkdownService::contentLength) */
    content_length: number
}

export interface PostEditProps {
    post: PostEditRecord
    minPublishLength: number
}

export type PostOutput = z.output<typeof PostSchema>
export type PostInput = z.input<typeof PostSchema>
