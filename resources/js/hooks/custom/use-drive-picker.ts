/**
 * @fileoverview Elegir una imagen de Google Drive con el selector de Google (Picker).
 *
 * El navegador solo envía el id del archivo: el servidor lo descarga, lo valida y lo devuelve.
 * Aquí sale como File, igual que uno del ordenador.
 */

import { ApiError, apiBlob, apiFetch } from "@/types/api"
import { Lang } from "@/store/lang-store"
import { IMAGE_TYPES } from "@/lib/schema-messages"
import { useState } from "react"

const SCRIPT = "https://apis.google.com/js/api.js"

/** Solo lo que se usa de la API de Google */
interface PickerResult { action: string, docs?: { id: string, name: string }[] }
interface PickerBuilder {
    addView(view: unknown): PickerBuilder
    setOAuthToken(token: string): PickerBuilder
    setDeveloperKey(key: string): PickerBuilder
    setAppId(id: string): PickerBuilder
    setLocale(locale: string): PickerBuilder
    setCallback(callback: (result: PickerResult) => void): PickerBuilder
    build(): { setVisible(visible: boolean): void }
}
interface GoogleWindow {
    gapi?: { load(name: string, options: { callback: () => void, onerror: () => void }): void }
    google?: {
        picker: {
            PickerBuilder: new () => PickerBuilder
            DocsView: new (id: string) => { setMimeTypes(types: string): unknown }
            ViewId: { DOCS_IMAGES: string }
            Action: { PICKED: string, CANCEL: string }
        }
    }
}

const google = () => window as unknown as GoogleWindow

/** El script de Google se carga la primera vez que se usa, no con la página */
const loadPicker = () => new Promise<void>((resolve, reject) => {
    const load = () => google().gapi!.load("picker", { callback: resolve, onerror: () => reject(new Error("picker")) })

    if (google().gapi) return load()

    const script = document.createElement("script")
    script.src = SCRIPT
    script.onload = load
    script.onerror = () => {
        script.remove()
        reject(new Error("picker"))
    }
    document.head.append(script)
})

interface PickerAccess { token: string, key: string, app_id: string | null }

const openPicker = ({ token, key, app_id }: PickerAccess, lang: Lang) => new Promise<{ id: string, name: string } | null>((resolve) => {
    const { picker } = google().google!

    const builder = new picker.PickerBuilder()
        .addView(new picker.DocsView(picker.ViewId.DOCS_IMAGES).setMimeTypes(IMAGE_TYPES.join(",")))
        .setOAuthToken(token)
        .setDeveloperKey(key)
        .setLocale(lang)
        .setCallback(({ action, docs }) => {
            if (action === picker.Action.PICKED) resolve(docs?.[0] ?? null)
            if (action === picker.Action.CANCEL) resolve(null)
        })

    // Sin él, el servidor no tendría permiso para abrir el archivo elegido (drive.file)
    if (app_id) builder.setAppId(app_id)

    builder.build().setVisible(true)

    // Dentro de un diálogo de React Aria, sin esta marca no dejaría usar el selector (retiene el foco)
    document.querySelectorAll(".picker-dialog, .picker-dialog-bg").forEach((node) => node.setAttribute("data-react-aria-top-layer", "true"))
})

/** La extensión sale del contenido que ha validado el servidor, no del nombre en Drive */
const toFile = (blob: Blob, name: string) =>
    new File([blob], `${name.replace(/\.[^.]+$/, "") || "drive"}.${blob.type.split("/")[1].replace("jpeg", "jpg")}`, { type: blob.type })

export interface DrivePickerError {
    /** Mensaje del servidor, ya traducido; null = texto genérico */
    message: string | null
    /** Falta conectar Google Drive: se ofrece el enlace a la configuración */
    needsConnection: boolean
}

export default function useDrivePicker(lang: Lang, onFile: (file: File) => void) {
    const [loading, setLoading] = useState(false)
    const [error, setError] = useState<DrivePickerError | null>(null)

    const pick = async () => {
        setLoading(true)
        setError(null)

        try {
            const [access] = await Promise.all([apiFetch(route("drive.picker")) as Promise<PickerAccess>, loadPicker()])
            const picked = await openPicker(access, lang)

            if (picked) onFile(toFile(await apiBlob(route("drive.image"), { file_id: picked.id }), picked.name))
        } catch (e) {
            const known = e instanceof ApiError && [409, 422, 503].includes(e.status)
            setError({
                message: known ? e.errors?.file_id ?? e.message : null,
                needsConnection: e instanceof ApiError && e.status === 409,
            })
        } finally {
            setLoading(false)
        }
    }

    return { pick, loading, error }
}
