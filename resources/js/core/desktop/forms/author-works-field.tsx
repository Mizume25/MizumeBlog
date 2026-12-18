/**
 * @fileoverview Campo de obras del autor: galería con las elegidas + diálogo para elegirlas
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import InputError from "@/components/input-error"
import { AUTHOR_FORM_TYPE } from "@/constants/author-form-constants"
import { WORK_FORM_CONSTANT } from "@/constants/work-form-constants"
import { Lang } from "@/store/lang-store"
import { CreateAuthorInput, CreateAuthorOutput } from "@/types"
import { WorkLocal } from "@/types/definitions"
import { Dialog } from '@animate-ui/react/primitives/radix-ui'
import { BookOpen, Check, ImageIcon, Library, Pencil, Plus, Search, X } from "lucide-react"
import { useMemo, useState } from "react"
import { Control, useController } from "react-hook-form"

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/** Minúsculas y sin tildes: "corazon" encuentra "Corazón" */
const normalize = (value: string) => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').trim()

interface AuthorWorksFieldProps {
    DATA: AUTHOR_FORM_TYPE
    lang: Lang
    /** Todas las obras disponibles, ordenadas por título desde el servidor */
    works: WorkLocal[]
    control: Control<CreateAuthorInput, unknown, CreateAuthorOutput>
}

/**
 * La única fuente de verdad es el valor del formulario (ids), sin estado duplicado.
 * Todos los botones son type="button" para que no envíen el formulario.
 */
export const AuthorWorksField = ({ DATA, lang, works, control }: AuthorWorksFieldProps) => {
    const { field, fieldState } = useController({ control, name: 'works' })

    // Set: comprobar si una obra está marcada en O(1) al pintar la galería
    const selectedIds = useMemo(() => new Set(field.value), [field.value])
    const selected = works.filter((work) => selectedIds.has(work.id))

    const T = DATA.works_dialog
    const MEDIUM = WORK_FORM_CONSTANT[lang].select_medium.options

    const toggle = (id: number) => field.onChange(
        selectedIds.has(id) ? field.value.filter((v) => v !== id) : [...field.value, id]
    )

    return (
        <Dialog.Root>
            <div className="w-full col-span-full flex flex-col gap-4 rounded-xl border-2 border-mizume-secondary bg-mizume-primary p-5 text-mizume-primary-foreground">
                <div className="flex flex-col gap-2">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b-2 pb-1">
                        <h3 className="flex items-center gap-2 text-xl font-bold italic">
                            <Library className="size-5" aria-hidden="true" />
                            {DATA.labels.works}
                            <span className="rounded-full bg-mizume-secondary px-2 text-sm not-italic text-mizume-secondary-foreground">
                                {selected.length}
                            </span>
                        </h3>
                        <Dialog.Trigger type="button" className={`flex items-center gap-1.5 rounded-md bg-mizume-fourthary px-3 py-1.5 text-sm font-bold text-mizume-fourthary-foreground cursor-pointer transition-opacity hover:opacity-80 ${FOCUS_RING}`}>
                            {selected.length ? <Pencil className="size-4" aria-hidden="true" /> : <Plus className="size-4" aria-hidden="true" />}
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
                                    <X className="size-4" aria-hidden="true" />
                                </button>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <Dialog.Trigger type="button" className={`flex w-full flex-col items-center gap-2 rounded-lg border-2 border-dashed border-current/30 px-4 py-8 text-sm opacity-70 cursor-pointer transition hover:opacity-100 ${FOCUS_RING}`}>
                        <BookOpen className="size-6" aria-hidden="true" />
                        {T.empty}
                    </Dialog.Trigger>
                )}

                <InputError message={fieldState.error?.message} />
            </div>

            <WorksDialogContent
                T={T}
                MEDIUM={MEDIUM}
                works={works}
                selectedIds={selectedIds}
                onToggle={toggle}
                onClear={() => field.onChange([])}
            />
        </Dialog.Root>
    )
}

interface WorksDialogContentProps {
    T: AUTHOR_FORM_TYPE['works_dialog']
    MEDIUM: Record<WorkLocal['medium'], string>
    works: WorkLocal[]
    selectedIds: ReadonlySet<number>
    onToggle: (id: number) => void
    onClear: () => void
}

/** Contenido del diálogo: buscador + portadas conmutables (aria-pressed) + Limpiar / Listo */
const WorksDialogContent = ({ T, MEDIUM, works, selectedIds, onToggle, onClear }: WorksDialogContentProps) => {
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
                className="fixed inset-0 z-50 m-auto flex h-fit max-h-[85vh] w-[calc(100%-2rem)] max-w-5xl flex-col gap-4 rounded-xl bg-popover p-4 text-popover-foreground shadow-xl outline-none sm:p-6"
            >
                <div className="flex flex-col gap-1.5 pr-8">
                    <Dialog.Title className="text-lg font-bold">{T.title}</Dialog.Title>
                    <Dialog.Description className="text-sm opacity-70">{T.description}</Dialog.Description>
                </div>

                <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div className="flex-1 rounded-md bg-input-border p-1">
                        <div className="relative">
                            <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 opacity-60" aria-hidden="true" />
                            <input
                                type="search"
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder={T.search}
                                aria-label={T.search}
                                className="h-10 w-full rounded-md bg-input px-3 pl-9 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                            />
                        </div>
                    </div>
                    <span className="shrink-0 text-sm opacity-70" aria-live="polite">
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
                                        <WorkCaption work={work} medium={MEDIUM[work.medium]} />
                                        {checked && (
                                            <span className="absolute top-4 right-4 rounded-full bg-mizume-tertiary p-1 text-mizume-tertiary-foreground shadow">
                                                <Check className="size-4" aria-hidden="true" />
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
                        className={`rounded-md px-4 py-2 text-sm font-bold cursor-pointer opacity-70 transition hover:opacity-100 disabled:cursor-not-allowed disabled:opacity-30 ${FOCUS_RING}`}
                    >
                        {T.clear}
                    </button>
                    <Dialog.Close type="button" className={`rounded-md bg-mizume-fourthary px-4 py-2 font-bold text-mizume-fourthary-foreground cursor-pointer hover:opacity-80 ${FOCUS_RING}`}>
                        {T.close}
                    </Dialog.Close>
                </div>

                <Dialog.Close type="button" aria-label={T.close} className={`absolute top-4 right-4 rounded-md p-1 cursor-pointer opacity-70 hover:opacity-100 ${FOCUS_RING}`}>
                    <X className="size-4" aria-hidden="true" />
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

const WorkCaption = ({ work, medium }: { work: WorkLocal, medium: string }) => (
    <span className="flex min-w-0 flex-col">
        <span className="line-clamp-2 text-sm font-bold" title={work.title}>{work.title}</span>
        <span className="text-xs opacity-70">{medium}</span>
    </span>
)
