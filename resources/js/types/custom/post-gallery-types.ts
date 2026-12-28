/**
 * @fileoverview Types del gestor de imágenes de un post (PostGalleryManager).
 * Lo comparten crear (imágenes que se suben en el momento) y editar (galería del post).
 */

import { IMAGE_TYPES, msg } from "@/lib/schema-messages";
import { Media } from "@/types/definitions";
import { z } from "zod";

/** Límites = ValidatesPostForm (MAX_IMAGES) y la regla images.*.file */
export const GALLERY_MAX_IMAGES = 30
export const GALLERY_MAX_MB = 5
export const GALLERY_TYPES = IMAGE_TYPES

/** Texto alternativo por idioma (custom_properties.alt de la media) */
export type GalleryAlt = { es: string, en: string }

/** Recorte en % de la imagen original (custom_properties.crop de la media) */
export type GalleryCrop = { x: number, y: number, width: number, height: number }

/** Imagen de la galería tal como la envía PostController::edit */
export interface PostGalleryMedia {
    id: number
    /** Clave de ![alt](media:clave) (slug) */
    name: string
    file_name: string
    original_url: string
    alt: Partial<Record<keyof GalleryAlt, string | null>>
    crop: GalleryCrop | null
    /** Sale en el contenido guardado, en algún idioma */
    used: boolean
}

/**
 * Una imagen del gestor. Según lo que tenga:
 * - id                → ya estaba en la galería (editar).
 * - id + file | media → la que estaba, reemplazada (toma el nombre del archivo nuevo; el markdown pasa a citarlo).
 * - file              → subida del ordenador.
 * - media             → elegida de la mediateca (el servidor la copia en la galería).
 */
export interface GalleryItem {
    /** Identidad en la lista (no cambia al reemplazar) */
    uid: string
    id: number | null
    file: File | null
    media: Media | null
    /** Nombre con el que la cita el .md: el del archivo original de este hueco */
    ref: string
    /** Solo las que ya estaban: lo que pinta el servidor */
    current: PostGalleryMedia | null
    alt: GalleryAlt
    /** null = imagen entera */
    crop: GalleryCrop | null
}

/** Lo que recibe el servidor por imagen (images[i][...]) */
export interface GalleryPayload {
    id: number | null
    media_id: number | null
    file: File | null
    ref: string
    alt: GalleryAlt
    crop: GalleryCrop | null
}

/** Archivos nuevos: imagen y como mucho GALLERY_MAX_MB (el servidor lo vuelve a comprobar) */
export const zGalleryItems = z.array(z.custom<GalleryItem>())
    .max(GALLERY_MAX_IMAGES, msg('max_items', { n: GALLERY_MAX_IMAGES }))
    .refine((items) => items.every((i) => !i.file || GALLERY_TYPES.includes(i.file.type)), msg('file_type'))
    .refine((items) => items.every((i) => !i.file || i.file.size <= GALLERY_MAX_MB * 1024 * 1024), msg('max_size', { n: GALLERY_MAX_MB }))
