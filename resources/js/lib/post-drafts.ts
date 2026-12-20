/**
 * @fileoverview Borradores del editor guardados en este navegador (localStorage).
 * Una clave por usuario, post e idioma: si se cierra la pestaña o falla el guardado, el texto sigue aquí.
 * Se borran al guardar, al descartarlos y al cerrar sesión (en un equipo compartido los vería otra persona).
 */

export interface StoredDraft {
    content: string
    /** Versión del archivo en la que se basa: si ya no es la actual, al guardar saldrá el conflicto */
    version: string
    /** Fecha ISO de la última escritura */
    savedAt: string
}

const PREFIX = "mizume:draft:"

export const draftKey = (userId: number, postId: number, locale: string) => `${PREFIX}${userId}:${postId}:${locale}`

/** null si no hay borrador, no se puede leer o el navegador bloquea el almacenamiento */
export const readDraft = (key: string): StoredDraft | null => {
    try {
        const draft = JSON.parse(localStorage.getItem(key) ?? "null")
        return typeof draft?.content === "string" && typeof draft.version === "string" ? draft : null
    } catch {
        return null
    }
}

/** false si no cabe o el navegador no lo permite */
export const writeDraft = (key: string, draft: Omit<StoredDraft, "savedAt">): boolean => {
    try {
        localStorage.setItem(key, JSON.stringify({ ...draft, savedAt: new Date().toISOString() }))
        return true
    } catch {
        return false
    }
}

export const removeDraft = (key: string) => {
    try {
        localStorage.removeItem(key)
    } catch {
        // Sin almacenamiento no hay nada que borrar
    }
}

const keysOf = (userId: number): string[] => {
    try {
        return Object.keys(localStorage).filter((key) => key.startsWith(`${PREFIX}${userId}:`))
    } catch {
        return []
    }
}

const LOGOUT = {
    es: "Tienes textos sin guardar en este navegador. Si cierras sesión, se borrarán. ¿Quieres cerrarla?",
    en: "You have unsaved texts in this browser. If you log out, they will be deleted. Do you want to log out?",
}

/** onBefore del botón de cerrar sesión: avisa si queda algún borrador. false = no salir */
export const confirmLogout = (userId: number, lang: "es" | "en"): boolean =>
    keysOf(userId).length === 0 || window.confirm(LOGOUT[lang])

/** onSuccess del botón de cerrar sesión. Se repite: el editor escribe su último borrador al desmontarse */
export const clearDrafts = (userId: number) => {
    const clear = () => keysOf(userId).forEach(removeDraft)
    clear()
    setTimeout(clear, 1000)
}

/** Descarga el texto como .md. Se genera aquí: funciona sin conexión y con la sesión caducada */
export const downloadMarkdown = (content: string, name: string) => {
    const url = URL.createObjectURL(new Blob([content], { type: "text/markdown;charset=utf-8" }))
    const link = document.createElement("a")
    link.href = url
    link.download = `${name}.md`
    link.click()
    setTimeout(() => URL.revokeObjectURL(url), 1000)
}
