/**
 * @fileoverview Botón «Elegir de Google Drive»: entrega la imagen elegida como un archivo más.
 * Lo usan el gestor de imágenes del post y la subida del editor.
 */

import { DATA_DRIVE } from "@/constants/drive-constants"
import useDrivePicker from "@/hooks/custom/use-drive-picker"
import { Lang } from "@/store/lang-store"
import { HardDrive } from "lucide-react"

interface DrivePickButtonProps {
    lang: Lang
    onFile: (file: File) => void
    /** Reemplaza una imagen en vez de añadirla */
    replace?: boolean
    disabled?: boolean
    className?: string
}

export default function DrivePickButton({ lang, onFile, replace = false, disabled = false, className = "" }: DrivePickButtonProps) {
    const T = DATA_DRIVE[lang].picker
    const { pick, loading, error } = useDrivePicker(lang, onFile)

    return (
        <>
            <button type="button" onClick={pick} disabled={disabled || loading} aria-busy={loading} className={className}>
                <HardDrive className="size-icon" aria-hidden="true" /> {loading ? T.loading : replace ? T.replace : T.action}
            </button>
            {error && (
                <p role="alert" className="w-full rounded-md bg-btn-danger px-4 py-2 text-sm font-bold text-btn-danger-foreground">
                    {error.message ?? T.failed}{" "}
                    {/* En otra pestaña: no se pierde lo escrito en el post */}
                    {error.needsConnection && <a href={route("drive.show")} target="_blank" rel="noopener" className="underline">{T.settings}</a>}
                </p>
            )}
        </>
    )
}
