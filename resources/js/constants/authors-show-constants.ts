/**
 * @fileoverview Textos de la biografía de un autor (authors/show). Los del editor son los de works/show (DATA_WORK_SHOW)
 */

import { Lang } from "@/store/lang-store"

const es = {
    /** Enlace al formulario del post: título, descripción, fecha e imágenes */
    form: "Datos e imágenes",
    community: "Esta biografía es de la comunidad: la puede mejorar cualquier editor. Tus cambios se publican al guardar y quedan «sin moderar» hasta que un administrador los revise.",
    draft: "Aún no está publicada: solo la ven los editores. Escribe el contenido y publícala desde «Datos e imágenes».",
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    form: "Details and images",
    community: "This biography belongs to the community: any editor can improve it. Your changes are published when you save and stay “unmoderated” until an administrator reviews them.",
    draft: "It is not published yet: only editors can see it. Write the content and publish it from “Details and images”.",
}

export const DATA_AUTHORS_SHOW: Record<Lang, typeof es> = { es, en }
export type DATA_AUTHORS_SHOW_TYPE = typeof es
