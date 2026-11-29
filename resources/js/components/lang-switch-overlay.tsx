import { useEffect } from 'react'
import Loading from '@/components/ui/loading'
import { useLangStore } from '@/store/lang-store'

/**
 * Muro esmerilado (opaco + desenfoque) que cubre toda la web mientras se cambia de idioma.
 * El contenido se intuye difuminado detrás, pero no se puede interactuar con él hasta que
 * terminan de cargar los textos del servidor.
 */
export function LangSwitchOverlay() {
    const switching = useLangStore((l) => l.switching)

    // Bloquea también el teclado (Tab, Enter, atajos…) mientras dura la carga
    useEffect(() => {
        if (!switching) return

        const block = (e: KeyboardEvent) => {
            e.preventDefault()
            e.stopPropagation()
        }
        ;(document.activeElement as HTMLElement | null)?.blur()
        window.addEventListener('keydown', block, true)

        return () => window.removeEventListener('keydown', block, true)
    }, [switching])

    if (!switching) return null

    return (
        <div
            aria-busy="true"
            aria-live="polite"
            className="fixed inset-0 z-[9999] flex h-dvh w-screen cursor-wait items-center justify-center bg-background/60 backdrop-blur-md backdrop-saturate-150 select-none animate-in fade-in duration-200"
            onPointerDownCapture={(e) => e.preventDefault()}
            onWheelCapture={(e) => e.preventDefault()}
            onContextMenu={(e) => e.preventDefault()}
        >
            <Loading
                text="Loading"
                className="flex flex-col items-center gap-2"
                textStyles="text-lg font-semibold text-[var(--mizume-primary)]"
            />
        </div>
    )
}

export default LangSwitchOverlay
