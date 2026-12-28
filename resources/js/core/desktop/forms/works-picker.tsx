/**
 * @fileoverview Campo para elegir varias obras (autores, series): galería con las elegidas + diálogo con buscador
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import InputError from "@/components/input-error"
import { WORK_FORM_CONSTANT } from "@/constants/work-form-constants"
import { Lang } from "@/store/lang-store"
import { WorkLocal } from "@/types/definitions"
import { Dialog } from '@animate-ui/react/primitives/radix-ui'
import { BookOpen, Check, ImageIcon, Library, Pencil, Plus, Search, X } from "lucide-react"
import { useMemo, useState } from "react"
import { cn } from "@/lib/utils"

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/** Minúsculas y sin tildes: "corazon" encuentra "Corazón" */
const normalize = (value: string) => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').trim()

export interface WorksPickerText {
    title: string
    description: string
    close: string
    edit: string
    add: string
    empty: string
    search: string
    no_results: string
    no_works: string
    selected: string
    remove: string
    clear: string
    /** Solo en series: la obra ya está en otra */
    inSeries?: (name: string) => string
}

interface WorksPickerProps {
    label: string
    T: WorksPickerText
    lang: Lang
    /** Todas las obras disponibles, ordenadas por título desde el servidor */
    works: WorkLocal[]
    /** Ids elegidos */
    value: number[]
    onChange: (ids: number[]) => void
    error?: string
    /** Aviso corto bajo el título en el diálogo */
    note?: (work: WorkLocal) => string | null
    className?: string
}

/** Controlado: los ids los guarda el formulario. Todos los botones son type="button" para no enviarlo */
export const WorksPicker = ({ label, T, lang, works, value, onChange, error, note, className }: WorksPickerProps) => {
    // Set: comprobar si una obra está marcada en O(1) al pintar la galería
    const selectedIds = useMemo(() => new Set(value), [value])
    const selected = works.filter((work) => selectedIds.has(work.id))

    const MEDIUM = WORK_FORM_CONSTANT[lang].select_medium.options

    const toggle = (id: number) => onChange(selectedIds.has(id) ? value.filter((v) => v !== id) : [...value, id])

    return (
        <Dialog.Root>
            <div className={cn("w-full col-span-full flex flex-col gap-4 rounded-xl border-2 border-mizume-secondary bg-mizume-primary p-5 text-mizume-primary-foreground", className)}>
                <div className="flex flex-col gap-2">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b-2 pb-1">
                        <h3 className="flex items-center gap-2 text-title-section font-bold italic">
                            <Library className="size-icon-lg" aria-hidden="true" />
                            {label}
                            <span className="rounded-full bg-mizume-secondary px-2 text-sm not-italic text-mizume-secondary-foreground">
                                {selected.length}
                            </span>
                        </h3>
                        <Dialog.Trigger type="button" className={`min-h-control-sm flex items-center gap-1.5 rounded-md bg-mizume-fourthary px-3 text-sm font-bold text-mizume-fourthary-foreground cursor-pointer transition-colors hover-tint ${FOCUS_RING}`}>
                            {selected.length ? <Pencil className="size-icon" aria-hidden="true" /> : <Plus className="size-icon" aria-hidden="true" />}
                            {selected.length ? T.edit : T.add}
                        </Dialog.Trigger>
                    </div>
                </div>

                {selected.length ? (
                    <ul className="grid max-h-128 grid-cols-2 gap-4 overflow-y-auto p-1 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                        {selected.map((work) => (
                            <li key={work.id} className="relative flex min-w-0 flex-col gap-2">
                                <WorkCover work={work} />
                                <WorkCaption work={work} medium={MEDIUM[work.medium]} />
                                <button
                                    type="button"
                                    onClick={() => toggle(work.id)}
                                    aria-label={`${T.remove} ${work.title}`}
                                    className={`absolute top-2 right-2 rounded-full bg-black/70 p-1.5 text-white cursor-pointer transition-colors hover:bg-btn-danger ${FOCUS_RING}`}
                                >
                                    <X className="size-icon" aria-hidden="true" />
                                </button>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <Dialog.Trigger type="button" className={`flex w-full flex-col items-center gap-2 rounded-lg border-2 border-dashed border-current/30 px-4 py-8 text-sm opacity-85 cursor-pointer transition hover:opacity-100 hover-tint ${FOCUS_RING}`}>
                        <BookOpen className="size-6" aria-hidden="true" />
                        {T.empty}
                    </Dialog.Trigger>
                )}

                <InputError message={error} />
            </div>

            <WorksDialogContent
                T={T}
                MEDIUM={MEDIUM}
                works={works}
                selectedIds={selectedIds}
                onToggle={toggle}
                onClear={() => onChange([])}
                note={note}
            />
        </Dialog.Root>
    )
}

interface WorksDialogContentProps {
    T: WorksPickerText
    MEDIUM: Record<WorkLocal['medium'], string>
    works: WorkLocal[]
    selectedIds: ReadonlySet<number>
    onToggle: (id: number) => void
    onClear: () => void
    note?: (work: WorkLocal) => string | null
}

/** Contenido del diálogo: buscador + portadas conmutables (aria-pressed) + Limpiar / Listo */
const WorksDialogContent = ({ T, MEDIUM, works, selectedIds, onToggle, onClear, note }: WorksDialogContentProps) => {
    const [query, setQuery] = useState('')
    const q = normalize(query)
    const visible = q
        ? works.filter((work) => normalize([work.title, work.abbreviation, ...(work.synonyms ?? [])].filter(Boolean).join(' ')).includes(q))
        : works

    return (
        <Dialog.Portal>
            <Dialog.Overlay className="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm" />
            {/* Centrado con inset + m-auto (sin translate): la animación de animate-ui usa transform */}
            <Dialog.Content
                onCloseAutoFocus={() => setQuery('')}
                className="fixed inset-0 z-50 m-auto flex h-fit max-h-[85vh] w-[calc(100%-2rem)] max-w-5xl flex-col gap-4 rounded-xl bg-popover p-panel text-popover-foreground shadow-xl outline-none"
            >
                <div className="flex flex-col gap-1.5 pr-8">
                    <Dialog.Title className="text-title-block font-bold">{T.title}</Dialog.Title>
                    <Dialog.Description className="text-sm opacity-85">{T.description}</Dialog.Description>
                </div>

                <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div className="flex-1 rounded-md bg-input-border p-1">
                        <div className="relative">
                            <Search className="pointer-events-none absolute left-3 top-1/2 size-icon -translate-y-1/2 opacity-85" aria-hidden="true" />
                            <input
                                type="search"
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder={T.search}
                                aria-label={T.search}
                                className="h-control w-full rounded-md bg-input px-3 pl-9 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                            />
                        </div>
                    </div>
                    <span className="shrink-0 text-sm opacity-85" aria-live="polite">
                        {selectedIds.size} {T.selected}
                    </span>
                </div>

                {/* Solo la galería hace scroll; cabecera y botones quedan fijos */}
                <div className="min-h-24 flex-1 overflow-y-auto p-1">
                    {visible.length ? (
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
                            {visible.map((work) => {
                                const checked = selectedIds.has(work.id)
                                return (
                                    <button
                                        key={work.id}
                                        type="button"
                                        aria-pressed={checked}
                                        onClick={() => onToggle(work.id)}
                                        className={`relative flex min-w-0 flex-col gap-2 rounded-xl border-2 p-2 text-left cursor-pointer transition-colors ${FOCUS_RING} ${checked
                                            ? 'border-mizume-tertiary bg-mizume-tertiary/15'
                                            : 'border-transparent hover:border-current/30'}`}
                                    >
                                        <WorkCover work={work} />
                                        <WorkCaption work={work} medium={MEDIUM[work.medium]} note={note?.(work)} />
                                        {checked && (
                                            <span className="absolute top-4 right-4 rounded-full bg-mizume-tertiary p-1 text-mizume-tertiary-foreground shadow">
                                                <Check className="size-icon" aria-hidden="true" />
                                            </span>
                                        )}
                                    </button>
                                )
                            })}
                        </div>
                    ) : (
                        <BlocTurtleMessage status="dead" text={works.length ? T.no_results : T.no_works} />
                    )}
                </div>

                <div className="flex items-center justify-between gap-2 border-t border-current/10 pt-4">
                    <button
                        type="button"
                        onClick={onClear}
                        disabled={!selectedIds.size}
                        className={`min-h-control inline-flex items-center justify-center rounded-md px-4 text-sm font-bold cursor-pointer opacity-85 transition hover:opacity-100 hover-tint disabled:cursor-not-allowed disabled:opacity-30 ${FOCUS_RING}`}
                    >
                        {T.clear}
                    </button>
                    <Dialog.Close type="button" className={`min-h-control inline-flex items-center justify-center rounded-md bg-mizume-fourthary px-4 font-bold text-mizume-fourthary-foreground cursor-pointer hover-tint ${FOCUS_RING}`}>
                        {T.close}
                    </Dialog.Close>
                </div>

                <Dialog.Close type="button" aria-label={T.close} className={`absolute top-4 right-4 rounded-md p-1 cursor-pointer opacity-85 hover:opacity-100 hover-tint ${FOCUS_RING}`}>
                    <X className="size-icon" aria-hidden="true" />
                </Dialog.Close>
            </Dialog.Content>
        </Dialog.Portal>
    )
}

/** Portada en proporción 2:3, o un icono si no tiene. alt vacío: el título va justo debajo */
const WorkCover = ({ work }: { work: WorkLocal }) => (
    <span className="flex aspect-2/3 w-full items-center justify-center overflow-hidden rounded-lg bg-mizume-secondary text-mizume-secondary-foreground">
        {work.cover_url ? (
            <img src={work.cover_url} alt="" loading="lazy" className="h-full w-full object-cover" />
        ) : (
            <ImageIcon className="size-8 opacity-50" aria-hidden="true" />
        )}
    </span>
)

const WorkCaption = ({ work, medium, note }: { work: WorkLocal, medium: string, note?: string | null }) => (
    <span className="flex min-w-0 flex-col">
        <span className="line-clamp-2 text-sm font-bold" title={work.title}>{work.title}</span>
        <span className="text-xs opacity-85">{medium}</span>
        {note && <span className="text-xs font-bold italic">{note}</span>}
    </span>
)
