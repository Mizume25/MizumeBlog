/**
 * @fileoverview Recortar una imagen del gestor (PostGalleryManager).
 *
 * No modifica el archivo: devuelve el área en % de la imagen original y el servidor genera la versión
 * recortada (Media::applyCrop). Por eso siempre se abre sobre la original y se puede deshacer.
 */

import { POST_GALLERY_CONSTANTS } from "@/constants/post-gallery-constants"
import { Lang } from "@/store/lang-store"
import { GalleryCrop } from "@/types/custom/post-gallery-types"
import { Check, Maximize, X } from "lucide-react"
import { useRef, useState } from "react"
import { Dialog, Heading, Modal, ModalOverlay } from "react-aria-components"
import ReactCrop, { centerCrop, makeAspectCrop, type PercentCrop } from "react-image-crop"
import "react-image-crop/dist/ReactCrop.css"

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const BUTTON = `inline-flex items-center justify-center gap-2 rounded-md px-3 py-2 text-sm font-bold cursor-pointer transition-opacity hover:opacity-80 ${FOCUS_RING}`

const FULL: PercentCrop = { unit: "%", x: 0, y: 0, width: 100, height: 100 }

/** Proporciones fijas; null = libre */
const ASPECTS = [
    { key: "free", value: null },
    { key: "1:1", value: 1 },
    { key: "4:3", value: 4 / 3 },
    { key: "16:9", value: 16 / 9 },
    { key: "3:4", value: 3 / 4 },
] as const

interface PostCropDialogProps {
    lang: Lang
    /** Nombre de la imagen, para el título */
    name: string
    /** Imagen original. null = cerrado */
    src: string | null
    crop: GalleryCrop | null
    onClose: () => void
    /** null = imagen entera */
    onApply: (crop: GalleryCrop | null) => void
}

export default function PostCropDialog({ src, onClose, ...props }: PostCropDialogProps) {
    return (
        <ModalOverlay
            isOpen={src !== null}
            onOpenChange={(open) => { if (!open) onClose() }}
            className="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        >
            <Modal className="w-full max-w-3xl">
                <Dialog className="flex max-h-[95dvh] flex-col gap-4 overflow-y-auto rounded-xl bg-popover p-4 text-popover-foreground shadow-xl outline-none sm:p-6">
                    {/* Se monta al abrir: cada vez empieza con el recorte guardado en el formulario */}
                    {src && <CropPanel src={src} onClose={onClose} {...props} />}
                </Dialog>
            </Modal>
        </ModalOverlay>
    )
}

const CropPanel = ({ lang, name, src, crop: saved, onClose, onApply }: PostCropDialogProps & { src: string }) => {
    const T = POST_GALLERY_CONSTANTS[lang].crop
    const imageRef = useRef<HTMLImageElement>(null)

    const [crop, setCrop] = useState<PercentCrop>(saved ? { unit: "%", ...saved } : FULL)
    const [aspect, setAspect] = useState<number | null>(null)

    const chooseAspect = (value: number | null) => {
        setAspect(value)
        const image = imageRef.current
        if (value === null || !image) return

        // La mayor área posible con esa proporción, centrada
        const { width, height } = image
        const byWidth = makeAspectCrop({ unit: "%", width: 100 }, value, width, height)
        const area = width / height <= value ? byWidth : makeAspectCrop({ unit: "%", height: 100 }, value, width, height)
        setCrop(centerCrop(area, width, height))
    }

    const apply = () => {
        const round = (n: number) => Math.round(n * 100) / 100
        const full = crop.width > 99.5 && crop.height > 99.5
        onApply(full ? null : { x: round(crop.x), y: round(crop.y), width: round(crop.width), height: round(crop.height) })
    }

    return (
        <>
            <div className="flex items-center justify-between gap-4">
                <Heading slot="title" className="min-w-0 truncate text-lg font-bold">{T.title(name)}</Heading>
                <button type="button" onClick={onClose} aria-label={T.cancel} className={`rounded-md p-1 cursor-pointer opacity-70 hover:opacity-100 ${FOCUS_RING}`}>
                    <X className="size-5" aria-hidden="true" />
                </button>
            </div>

            <p className="text-sm opacity-80">{T.hint}</p>

            <div role="group" aria-label={T.aspect} className="flex flex-row flex-wrap gap-2">
                {ASPECTS.map(({ key, value }) => (
                    <button
                        key={key}
                        type="button"
                        aria-pressed={aspect === value}
                        onClick={() => chooseAspect(value)}
                        className={`${BUTTON} bg-mizume-fourthary text-mizume-fourthary-foreground aria-pressed:bg-mizume-tertiary aria-pressed:text-mizume-tertiary-foreground`}
                    >
                        {key === "free" ? T.free : key}
                    </button>
                ))}
            </div>

            <div className="flex justify-center rounded-lg bg-black/60 p-3">
                <ReactCrop
                    crop={crop}
                    onChange={(_, percent) => setCrop(percent)}
                    aspect={aspect ?? undefined}
                    minWidth={20}
                    minHeight={20}
                    // Un clic fuera no borra la selección: siempre hay un área
                    keepSelection
                    ruleOfThirds
                    ariaLabels={T.aria}
                >
                    <img ref={imageRef} src={src} alt="" className="max-h-[55dvh]" />
                </ReactCrop>
            </div>

            <div className="flex flex-row flex-wrap justify-end gap-2">
                <button type="button" onClick={() => { setAspect(null); setCrop(FULL) }} className={`${BUTTON} bg-mizume-fourthary text-mizume-fourthary-foreground`}>
                    <Maximize size={16} aria-hidden="true" /> {T.full}
                </button>
                <button type="button" onClick={apply} className={`${BUTTON} bg-btn-success text-btn-success-foreground`}>
                    <Check size={16} aria-hidden="true" /> {T.apply}
                </button>
            </div>
        </>
    )
}
