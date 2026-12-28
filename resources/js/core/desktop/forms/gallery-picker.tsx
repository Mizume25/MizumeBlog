/**
 * @fileoverview Selector de imágenes de la galería de un post (reclamaciones y reportes).
 * Controlado: recibe los ids marcados y devuelve la lista nueva al pulsar una imagen.
 */

import { cn } from "@/lib/utils"
import { ClaimMedia } from "@/types/custom/claims-types"
import { Check } from "lucide-react"
import { useMemo } from "react"

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

export interface GalleryPickerLabels {
    select: string
    unselect: string
    credit: string
}

interface GalleryPickerProps {
    media: ClaimMedia[]
    value: number[]
    onChange: (ids: number[]) => void
    labels: GalleryPickerLabels
}

export const GalleryPicker = ({ media, value, onChange, labels }: GalleryPickerProps) => {
    // Set: comprobar si una imagen está marcada en O(1) al pintar
    const selected = useMemo(() => new Set(value), [value])

    const toggle = (id: number) => onChange(selected.has(id) ? value.filter((v) => v !== id) : [...value, id])

    return (
        <ul className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            {media.map((image) => {
                const isSelected = selected.has(image.id)

                return (
                    <li key={image.id}>
                        <button
                            type="button"
                            onClick={() => toggle(image.id)}
                            aria-pressed={isSelected}
                            aria-label={`${isSelected ? labels.unselect : labels.select}: ${image.name}`}
                            className={cn(
                                "group relative flex w-full flex-col overflow-hidden rounded-lg border-2 bg-mizume-secondary text-left cursor-pointer transition",
                                isSelected ? "border-mizume-fourthary ring-2 ring-mizume-fourthary" : "border-transparent hover:border-mizume-secondary-foreground/40",
                                FOCUS_RING,
                            )}
                        >
                            <img
                                src={image.preview_url || image.original_url}
                                alt=""
                                loading="lazy"
                                className={cn("aspect-square w-full object-cover transition", isSelected ? "opacity-100" : "opacity-80 group-hover:opacity-100")}
                            />
                            <span
                                aria-hidden="true"
                                className={cn(
                                    "absolute top-2 right-2 flex size-6 items-center justify-center rounded-full border-2 border-white transition",
                                    isSelected ? "bg-mizume-fourthary text-mizume-fourthary-foreground" : "bg-black/40 text-transparent",
                                )}
                            >
                                <Check className="size-icon" />
                            </span>
                            <span className="flex flex-col gap-0.5 p-2 text-xs text-mizume-secondary-foreground">
                                <span className="truncate font-bold">{image.name}</span>
                                {image.credit?.artist && (
                                    <span className="truncate opacity-85">{labels.credit} {image.credit.artist}</span>
                                )}
                            </span>
                        </button>
                    </li>
                )
            })}
        </ul>
    )
}
