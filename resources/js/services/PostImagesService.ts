/**
 * @fileoverview Imágenes de un .md frente al gestor de imágenes (PostGalleryManager).
 *
 * Es el MISMO criterio que MarkdownService::import (PHP), para avisar antes de enviar:
 * - http(s), //host y rutas del sitio (/…): se conservan.
 * - media:clave: se conserva si la galería tiene esa clave.
 * - Del ordenador (foto.png, img/foto.png, C:\…\foto.png): se busca por nombre de archivo
 *   (sin mayúsculas) o por clave (slug del nombre sin extensión). Si no está, se quita.
 */

import { GalleryAlt, GalleryCrop, GalleryItem, GalleryPayload, PostGalleryMedia } from "@/types/custom/post-gallery-types";
import { Media } from "@/types/definitions";

/** Grupos: 1 alt · 2 destino entre <> · 3 destino sin <> (igual que IMAGE_ANY) */
const IMAGE = /!\[((?:[^\]\\]|\\.)*)\]\((?:<([^<>\n]+)>|([^\s<>()]+))(?:[ \t]+(?:"[^"]*"|'[^']*'))?[ \t]*\)/g

const WEB = /^(?:https?:)?\/\/|^\/(?!\/)/i

/** Aproximación a Str::slug: "Mi Foto_1" → "mi-foto-1" */
export const slug = (text: string): string => text
    .normalize("NFKD").replace(/[\u0300-\u036f]/g, "")
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "")

/** Nombre sin extensión */
const stem = (name: string) => name.replace(/\.[^.]*$/, "")

/** Nombre de archivo de una ruta: sin carpeta (/ o \), ?query ni #fragmento */
const fileOf = (path: string): string => {
    const name = path.replace(/[?#].*$/, "").replace(/\\/g, "/").split("/").pop() ?? ""
    try { return decodeURIComponent(name) } catch { return name }
}

export type ImageRefState = "web" | "linked" | "missing"

export interface ImageRef {
    /** Destino tal como está escrito en el .md */
    destination: string
    /** Nombre a mostrar (archivo o media:clave) */
    label: string
    state: ImageRefState
}

/** Nombres (minúsculas) y claves con los que el .md puede citar una imagen del gestor */
const namesOf = (item: GalleryItem): { files: string[], keys: string[] } => {
    // Tras reemplazar valen los dos nombres: el nuevo y el anterior (el servidor cambia las citas al nuevo)
    const files = [item.file?.name ?? item.media?.file_name, item.current?.file_name ?? item.ref].filter((name) => name !== undefined)

    return {
        files: files.map((name) => name.toLowerCase()),
        keys: [...files.map((name) => slug(stem(name))), ...(item.current ? [item.current.name] : [])],
    }
}

/**
 * ¿La imagen no sale en el contenido? Al guardar no se asociaría al post (PostGalleryService::releaseUnused).
 * Una que ya se usa no se marca: el .md nuevo solo cambia un idioma y puede seguir en el otro.
 */
export const isUnused = (item: GalleryItem, markdown: string | null | undefined): boolean =>
    !item.current?.used && (!markdown || imageRefs(markdown, [item]).every((ref) => ref.state !== "linked"))

/** Clasifica cada imagen del .md (sin repetir destinos) */
export function imageRefs(markdown: string, items: GalleryItem[]): ImageRef[] {
    const files = new Set<string>()
    const keys = new Set<string>()
    items.forEach((item) => {
        const names = namesOf(item)
        names.files.forEach((f) => files.add(f))
        names.keys.forEach((k) => keys.add(k))
    })

    const seen = new Map<string, ImageRef>()

    for (const m of markdown.matchAll(IMAGE)) {
        const destination = m[2] || m[3] || ""
        if (seen.has(destination)) continue

        let ref: ImageRef
        if (WEB.test(destination)) {
            ref = { destination, label: destination, state: "web" }
        } else if (destination.startsWith("media:")) {
            ref = { destination, label: destination, state: keys.has(destination.slice(6)) ? "linked" : "missing" }
        } else {
            const file = fileOf(destination)
            const linked = file !== "" && (files.has(file.toLowerCase()) || keys.has(slug(stem(file))))
            ref = { destination, label: file || destination, state: linked ? "linked" : "missing" }
        }

        seen.set(destination, ref)
    }

    return [...seen.values()]
}

const emptyAlt = (): GalleryAlt => ({ es: "", en: "" })

let sequence = 0
const uid = () => `img-${Date.now().toString(36)}-${(sequence++).toString(36)}`

/** La galería del post (editar) como lista del gestor */
export const fromGallery = (gallery: PostGalleryMedia[]): GalleryItem[] => gallery.map((media) => ({
    uid: `media-${media.id}`,
    id: media.id,
    file: null,
    media: null,
    ref: media.name,
    current: media,
    alt: { es: media.alt?.es ?? "", en: media.alt?.en ?? "" },
    crop: media.crop,
}))

/** Imagen nueva subida del ordenador */
export const fromFile = (file: File): GalleryItem => ({
    uid: uid(), id: null, file, media: null, ref: file.name, current: null, alt: emptyAlt(), crop: null,
})

/** Texto alternativo de una imagen de la mediateca */
export const altOfMedia = (media: Media): GalleryAlt => {
    const alt = media.custom_properties?.alt as Partial<GalleryAlt> | undefined
    return { es: alt?.es ?? "", en: alt?.en ?? "" }
}

/** Imagen nueva elegida de la mediateca */
export const fromMedia = (media: Media, alt: GalleryAlt): GalleryItem => ({
    uid: uid(), id: null, file: null, media, ref: media.file_name, current: null, alt, crop: null,
})

const sameCrop = (a: GalleryCrop | null, b: GalleryCrop | null): boolean =>
    a === b || (a !== null && b !== null && a.x === b.x && a.y === b.y && a.width === b.width && a.height === b.height)

/** ¿Ha cambiado algo respecto a la lista inicial? (orden, alt, recorte, archivos, altas o bajas) */
export const isChanged = (items: GalleryItem[], initial: GalleryItem[]): boolean =>
    items.length !== initial.length || items.some((item, i) => {
        const base = initial[i]
        return item.uid !== base.uid || item.file !== base.file || item.media !== base.media
            || item.alt.es !== base.alt.es || item.alt.en !== base.alt.en || !sameCrop(item.crop, base.crop)
    })

/** Mismo contenido, en el orden inicial; las nuevas, al final en su orden */
export const initialOrder = (items: GalleryItem[], initial: GalleryItem[]): GalleryItem[] => {
    const position = new Map(initial.map((item, i) => [item.uid, i]))
    const rank = (item: GalleryItem, i: number) => position.get(item.uid) ?? initial.length + i
    return items.map((item, i) => ({ item, rank: rank(item, i) })).sort((a, b) => a.rank - b.rank).map(({ item }) => item)
}

/** Lo que envía el formulario (images[i][...]); el orden de la lista es el de la galería */
export const toPayload = (items: GalleryItem[]): GalleryPayload[] => items.map((item) => ({
    id: item.id,
    media_id: item.media?.id ?? null,
    file: item.file,
    ref: item.ref,
    alt: item.alt,
    crop: item.crop,
}))
