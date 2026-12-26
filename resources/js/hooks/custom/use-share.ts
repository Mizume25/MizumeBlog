import { SHARE_CONSTANTS } from "@/constants/share-constants"
import { useLangStore } from "@/store/lang-store"
import { toast } from "sonner"

const INSTAGRAM_INBOX = "https://www.instagram.com/direct/inbox/"

const isCancel = (error: unknown) => error instanceof DOMException && error.name === "AbortError"

/**
 * Compartir la página actual, sin API ni scripts de terceros: enlaces públicos, portapapeles y el menú del móvil.
 *
 * Instagram no tiene enlace para compartir desde una web: en el móvil se pasa por el menú del sistema
 * (navigator.share) y en el ordenador se copia el enlace y se abren los mensajes.
 */
export default function useShare(title: string) {
    const T = SHARE_CONSTANTS[useLangStore((l) => l.lang)]

    const url = window.location.origin + window.location.pathname

    // En el ordenador el menú del sistema no ofrece Instagram
    const mobile = typeof navigator.share === "function" && window.matchMedia("(pointer: coarse)").matches

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(url)
            toast.success(T.copied)
            return true
        } catch {
            toast.error(T.copy_error)
            return false
        }
    }

    const instagram = async () => {
        if (!mobile) {
            if (await copy()) window.open(INSTAGRAM_INBOX, "_blank", "noopener,noreferrer")
            return
        }

        try {
            await navigator.share({ title, url })
        } catch (error) {
            if (!isCancel(error)) toast.error(T.share_error)
        }
    }

    return {
        T,
        mobile,
        whatsappUrl: `https://wa.me/?${new URLSearchParams({ text: `${title}\n${url}` })}`,
        xUrl: `https://x.com/intent/post?${new URLSearchParams({ text: title, url })}`,
        copy,
        instagram,
    }
}
