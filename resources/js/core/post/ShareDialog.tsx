/**
 * @fileoverview Botón «Compartir» de la cabecera del post, junto al PDF, con su diálogo.
 * Lo ve cualquiera, también sin sesión: no pasa por el servidor.
 */

import useShare from "@/hooks/custom/use-share"
import { cn } from "@/lib/utils"
import { Dialog } from "@animate-ui/react/primitives/radix-ui"
import { Link2, Share2, X } from "lucide-react"
import { ComponentType } from "react"
import { SiInstagram, SiWhatsapp, SiX } from "react-icons/si"

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const OPTION = `flex w-full items-center gap-4 rounded-lg border border-current/20 p-3 text-left cursor-pointer transition-colors hover:bg-current/10 ${FOCUS_RING}`

export default function ShareDialog({ title, className }: { title: string, className?: string }) {
    const { T, mobile, whatsappUrl, xUrl, copy, instagram } = useShare(title)

    return (
        <Dialog.Root>
            <Dialog.Trigger type="button" aria-label={T.title} className={cn("cursor-pointer", FOCUS_RING, className)}>
                <Share2 aria-hidden="true" className="shrink-0" />
                {/* Solo el icono donde no cabe el texto: depende de las columnas de PostHeader */}
                <span className="hidden @min-[17rem]:inline @min-[22rem]:hidden @md:inline @3xl:hidden @5xl:inline">{T.title}</span>
            </Dialog.Trigger>
            <Dialog.Portal>
                <Dialog.Overlay className="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm" />
                {/* Centrado con inset + m-auto (sin translate): la animación de animate-ui usa transform */}
                <Dialog.Content className="fixed inset-0 z-50 m-auto flex h-fit max-h-[85dvh] w-[calc(100%-2rem)] max-w-md flex-col overflow-hidden rounded-xl bg-popover text-popover-foreground shadow-xl outline-none">
                    {/* El scroll va dentro: en el marco taparía sus esquinas redondeadas */}
                    <div className="flex min-h-0 flex-col gap-4 overflow-y-auto p-panel">
                    <div className="flex flex-col gap-1.5 pr-8">
                        <Dialog.Title className="text-title-block font-bold">{T.title}</Dialog.Title>
                        <Dialog.Description className="text-sm opacity-85">{T.description}</Dialog.Description>
                    </div>

                    <div className="flex flex-col gap-2">
                        <a href={whatsappUrl} target="_blank" rel="noopener noreferrer" className={OPTION}>
                            <OptionText icon={SiWhatsapp} name={T.whatsapp.name} hint={T.whatsapp.hint} />
                            <span className="sr-only">{T.new_tab}</span>
                        </a>
                        <button type="button" onClick={instagram} className={OPTION}>
                            <OptionText icon={SiInstagram} name={T.instagram.name} hint={mobile ? T.instagram.mobile : T.instagram.desktop} />
                        </button>
                        <a href={xUrl} target="_blank" rel="noopener noreferrer" className={OPTION}>
                            <OptionText icon={SiX} name={T.x.name} hint={T.x.hint} />
                            <span className="sr-only">{T.new_tab}</span>
                        </a>
                        <button type="button" onClick={copy} className={OPTION}>
                            <OptionText icon={Link2} name={T.copy.name} hint={T.copy.hint} />
                        </button>
                    </div>
                    </div>

                    <Dialog.Close type="button" aria-label={T.close} className={`absolute top-4 right-4 rounded-md p-1 cursor-pointer opacity-85 hover:opacity-100 hover-tint ${FOCUS_RING}`}>
                        <X className="size-icon" aria-hidden="true" />
                    </Dialog.Close>
                </Dialog.Content>
            </Dialog.Portal>
        </Dialog.Root>
    )
}

const OptionText = ({ icon: Icon, name, hint }: { icon: ComponentType<{ className?: string }>, name: string, hint: string }) => (
    <>
        <span aria-hidden="true" className="shrink-0"><Icon className="size-6" /></span>
        <span className="flex min-w-0 flex-col">
            <span className="font-bold">{name}</span>
            <span className="text-sm opacity-85">{hint}</span>
        </span>
    </>
)
