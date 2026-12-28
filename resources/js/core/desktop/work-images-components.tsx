/**
 * @fileoverview Componentes de panel/workshop/entities/work/images: una tarjeta por ficha
 * (portada de obra o foto de autor) y la barra de «Aplicar cambios».
 */
import InputError from "@/components/input-error"
import { WORK_IMAGES_CONSTANTS } from "@/constants/work-images-constants"
import useWorkImages, { imageKey } from "@/hooks/custom/use-work-images"
import { cn } from "@/lib/utils"
import { Lang } from "@/store/lang-store"
import { ImageEntity, ImageKind } from "@/types/custom/work-images-types"
import { Link } from "@inertiajs/react"
import { ImageIcon, ImagePlus, Pencil, X } from "lucide-react"
import { DragEvent, useState } from "react"

type Texts = (typeof WORK_IMAGES_CONSTANTS)[Lang]
type ImagesState = ReturnType<typeof useWorkImages>

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const BUTTON = `min-h-control-sm inline-flex items-center justify-center rounded-md px-3 text-sm font-bold cursor-pointer transition-colors hover-tint disabled:cursor-not-allowed disabled:opacity-50 ${FOCUS_RING}`

interface ImageSectionProps {
    T: Texts
    title: string
    kind: ImageKind
    entities: ImageEntity[]
    images: ImagesState
}

/** Portadas (3:4) o fotos de autor (cuadradas), en rejilla */
export function ImageSection({ T, title, kind, entities, images }: ImageSectionProps) {
    if (entities.length === 0) return null

    return (
        <section className="flex flex-col gap-3" aria-labelledby={`images-${kind}`}>
            <h2 id={`images-${kind}`} className="border-b-2 border-mizume-primary pb-1 text-title-section font-bold italic">
                {title} <span className="text-base font-normal opacity-85">({entities.length})</span>
            </h2>
            <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                {entities.map((entity) => <ImageCard key={entity.id} T={T} kind={kind} entity={entity} images={images} />)}
            </ul>
        </section>
    )
}

function ImageCard({ T, kind, entity, images }: { T: Texts, kind: ImageKind, entity: ImageEntity, images: ImagesState }) {
    const key = imageKey(kind, entity.id)
    const staged = images.staged[key]
    const error = images.errors[key]
    const [dragging, setDragging] = useState(false)
    const inputId = `image-${key.replace(".", "-")}`
    const src = staged?.url ?? entity.image_url

    const onDrop = (e: DragEvent) => {
        e.preventDefault()
        setDragging(false)
        const file = e.dataTransfer.files?.[0]
        if (file) images.stage(kind, entity.id, file)
    }

    return (
        <li
            onDragOver={(e) => { e.preventDefault(); setDragging(true) }}
            onDragLeave={() => setDragging(false)}
            onDrop={onDrop}
            className={cn(
                "flex min-w-0 flex-col overflow-hidden rounded-xl border-2 bg-mizume-secondary text-mizume-secondary-foreground transition-colors",
                staged ? "border-mizume-tertiary" : "border-transparent",
                dragging && "border-dashed border-input-focus",
                error && "border-btn-danger",
            )}
        >
            <div className={cn("relative bg-black/20", kind === "covers" ? "aspect-[3/4]" : "aspect-square")}>
                {src
                    ? <img src={src} alt="" className="h-full w-full object-cover" />
                    : <div className="flex h-full items-center justify-center" aria-hidden="true"><ImageIcon className="size-8 opacity-40" /></div>}
                {staged && (
                    <span className="absolute left-2 top-2 rounded-full bg-mizume-tertiary px-2 py-0.5 text-xs font-bold text-mizume-tertiary-foreground">
                        {T.pending}
                    </span>
                )}
            </div>

            <div className="flex flex-1 flex-col gap-2 p-2">
                <p className="line-clamp-2 text-sm font-bold" title={entity.title}>{entity.title}</p>

                <div className="mt-auto flex flex-wrap items-center gap-1.5">
                    <label
                        htmlFor={inputId}
                        className={cn(BUTTON, "inline-flex items-center gap-1 bg-mizume-primary text-mizume-primary-foreground has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-input-focus")}
                    >
                        <ImagePlus className="size-icon" aria-hidden="true" />
                        {staged ? T.change : T.choose}
                        <input
                            id={inputId}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            className="sr-only"
                            aria-label={`${staged ? T.change : T.choose}: ${entity.title}`}
                            aria-describedby={error ? `${inputId}-error` : undefined}
                            disabled={images.processing}
                            onChange={(e) => {
                                const file = e.target.files?.[0]
                                if (file) images.stage(kind, entity.id, file)
                                // Para poder volver a elegir el mismo archivo
                                e.target.value = ""
                            }}
                        />
                    </label>
                    {staged && (
                        <button type="button" onClick={() => images.unstage(kind, entity.id)} disabled={images.processing} aria-label={`${T.remove}: ${entity.title}`} className={cn(BUTTON, "px-2")}>
                            <X className="size-icon" aria-hidden="true" />
                        </button>
                    )}
                    <Link href={entity.edit_url} aria-label={`${T.edit}: ${entity.title}`} className={cn(BUTTON, "ml-auto px-2 opacity-80")}>
                        <Pencil className="size-icon" aria-hidden="true" />
                    </Link>
                </div>
                <div id={`${inputId}-error`}><InputError message={error} /></div>
            </div>
        </li>
    )
}

/** Barra fija abajo: cuántas hay por guardar, Descartar y Aplicar cambios */
export function ImagesApplyBar({ T, images }: { T: Texts, images: ImagesState }) {
    return (
        <div className="sticky bottom-0 z-10 flex flex-col gap-3 rounded-t-xl border-t border-border/60 bg-secondary/95 p-4 text-secondary-foreground backdrop-blur sm:flex-row sm:items-center sm:justify-between">
            <p className="text-sm font-bold" aria-live="polite">{T.staged(images.count)}</p>
            <div className="flex flex-wrap items-center gap-2">
                <Link href={route("panel.workshop")} className={cn(BUTTON, "border border-border")}>{T.done}</Link>
                <button type="button" onClick={images.discard} disabled={images.count === 0 || images.processing} className={cn(BUTTON, "border border-border")}>
                    {T.discard}
                </button>
                <button
                    type="button"
                    onClick={images.apply}
                    disabled={images.count === 0 || images.processing}
                    aria-busy={images.processing}
                    className={cn(BUTTON, "bg-mizume-tertiary px-5 py-2 text-mizume-tertiary-foreground")}
                >
                    {images.processing ? T.applying : T.apply}
                </button>
            </div>
        </div>
    )
}
