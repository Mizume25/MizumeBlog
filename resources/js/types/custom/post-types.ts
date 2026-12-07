/**
 * @fileoverview Types de post
 */

import { msg, zConsent, zFile, zOptionalText, zOptionalTranslatable, zTranslatable } from "@/lib/schema-messages";

/** Tipos MIME aceptados para el .md ('' = el navegador no lo detecta, p. ej. en Windows) */
export const MARKDOWN_TYPES = ['text/markdown', 'text/x-markdown', 'text/plain', '']
import { Author, Paginated, PostType, Tag, WorkRecord } from "@/types/definitions";
import { z } from "zod";

/**
 * Props que la página de crear recibe de Inertia.
 * Las tres son Inertia::optional: solo llegan cuando el diálogo de obra o de autor las pide (partial reload).
 */
export interface PostProps {
    works?: Paginated<WorkRecord>
    workTags?: Tag[]
    authors?: Paginated<Author>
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
    work_id: z.number().int().nullable(),
    author_id: z.number().int().nullable(),
    // Condiciones de post_create: se piden en cada post (withConsent en post-form)
    accept_terms: zConsent(),
})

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
    /** Vista pública (Post::showUrl). null = aún no se puede ver (artículo sin publicar) */
    show_url: string | null
    work_id: number | null
    author_id: number | null
    work: WorkRecord | null
    author: Author | null
}

export interface PostEditProps {
    post: PostEditRecord
}

export type PostOutput = z.output<typeof PostSchema>
export type PostInput = z.input<typeof PostSchema>
