/**
 * @fileoverview Google Drive: página settings/drive y botón para elegir imágenes
 */

import { Lang } from "@/store/lang-store"
import type { DriveError } from "@/types/custom/drive-types"

/** Milisegundos entre consultas del progreso, solo con una copia en marcha */
export const DRIVE_POLL_MS = 3000

const es = {
    title: "Google Drive",
    subtitle: "Guarda una copia de tus posts en tu Drive y usa tus imágenes en el blog",
    unavailable: "Google Drive no está disponible en este momento.",
    connect: {
        text: "Solo podremos ver los archivos que crea MizumeBlog y las imágenes que elijas. El resto de tu Drive sigue siendo privado.",
        privacy: "Política de privacidad",
        action: "Conectar Google Drive",
        again: "Volver a conectar",
        expired: "El permiso de Google Drive ha caducado o lo has retirado. Vuelve a conectarlo para guardar copias.",
        connected: "Conectado",
    },
    disconnect: {
        action: "Desconectar",
        title: "¿Desconectar Google Drive?",
        text: "Retiraremos el permiso. La copia que ya está en tu Drive se conserva.",
        confirm: "Desconectar",
        cancel: "Cancelar",
    },
    backup: {
        title: "Copia de tus posts",
        text: (posts: number) => posts === 1
            ? "Tienes 1 post. Se guarda en PDF y en Markdown, en cada idioma en el que esté escrito."
            : `Tienes ${posts} posts. Se guardan en PDF y en Markdown, en cada idioma en el que estén escritos. Los no publicados van en la carpeta «Borradores».`,
        replace: "Cada copia sustituye a la anterior, que no se borra hasta que la nueva está completa.",
        empty: "Aún no tienes posts que guardar.",
        action: "Guardar mis posts en Drive",
        running: "Guardando tus posts…",
        leave: "Puedes cerrar esta página: la copia sigue en marcha.",
        last: "Última copia",
        never: "Todavía no has guardado ninguna copia.",
        folder: "Abrir la carpeta en Drive",
    },
    errors: {
        auth: "La última copia no se ha completado: falta el permiso de Google Drive.",
        quota: "La última copia no se ha completado: tu Google Drive está lleno.",
        not_found: "La última copia no se ha completado: la carpeta se borró mientras se guardaba. Inténtalo de nuevo.",
        temporary: "La última copia no se ha completado: Google Drive no respondía. Inténtalo más tarde.",
        unknown: "La última copia no se ha completado. Inténtalo de nuevo.",
    } as Record<DriveError, string>,
    picker: {
        action: "Elegir de Google Drive",
        replace: "Reemplazar desde Drive",
        loading: "Abriendo Google Drive…",
        failed: "No se ha podido abrir Google Drive. Inténtalo de nuevo.",
        settings: "Abrir la configuración de Google Drive",
        hint: "Solo imágenes JPG, PNG o WebP de hasta 5 MB. Los documentos y otros archivos no aparecen.",
    },
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    title: "Google Drive",
    subtitle: "Save a copy of your posts to your Drive and use your images on the blog",
    unavailable: "Google Drive is not available right now.",
    connect: {
        text: "We can only see the files MizumeBlog creates and the images you choose. The rest of your Drive stays private.",
        privacy: "Privacy policy",
        action: "Connect Google Drive",
        again: "Reconnect",
        expired: "The Google Drive permission has expired or you have withdrawn it. Reconnect to save backups.",
        connected: "Connected",
    },
    disconnect: {
        action: "Disconnect",
        title: "Disconnect Google Drive?",
        text: "We will withdraw the permission. The copy already in your Drive is kept.",
        confirm: "Disconnect",
        cancel: "Cancel",
    },
    backup: {
        title: "Backup of your posts",
        text: (posts) => posts === 1
            ? "You have 1 post. It is saved as PDF and Markdown, in each language it is written in."
            : `You have ${posts} posts. They are saved as PDF and Markdown, in each language they are written in. Unpublished ones go in the “Borradores” (drafts) folder.`,
        replace: "Each backup replaces the previous one, which is not deleted until the new one is complete.",
        empty: "You have no posts to save yet.",
        action: "Save my posts to Drive",
        running: "Saving your posts…",
        leave: "You can close this page: the backup keeps running.",
        last: "Last backup",
        never: "You have not saved any backup yet.",
        folder: "Open the folder in Drive",
    },
    errors: {
        auth: "The last backup was not completed: the Google Drive permission is missing.",
        quota: "The last backup was not completed: your Google Drive is full.",
        not_found: "The last backup was not completed: the folder was deleted while saving. Please try again.",
        temporary: "The last backup was not completed: Google Drive was not responding. Please try later.",
        unknown: "The last backup was not completed. Please try again.",
    },
    picker: {
        action: "Choose from Google Drive",
        replace: "Replace from Drive",
        loading: "Opening Google Drive…",
        failed: "Google Drive could not be opened. Please try again.",
        settings: "Open the Google Drive settings",
        hint: "Only JPG, PNG or WebP images up to 5 MB. Documents and other files are not shown.",
    },
}

export const DATA_DRIVE: Record<Lang, typeof es> = { es, en }
export type DATA_DRIVE_TYPE = typeof es
