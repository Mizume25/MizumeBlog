/**
 * PinnedList genérico: separa una lista en destacados / no destacados.
 * - El criterio de "destacado" lo decide quien lo usa (isPinned / setPinned).
 * - Los no destacados se paginan en cliente (slice sobre el array ya cargado):
 *   aquí interesa tener todos los datos disponibles, sin paginación backend.
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import * as React from "react"
import {
    PinnedList as PinnedListRoot,
    PinnedListItem,
    PinnedListItems,
    PinnedListLabel,
    PinnedListPinned,
    PinnedListTrigger,
    PinnedListUnpinned,
} from "@animate-ui/react/primitives/pinned-list"
import { Reorder, useDragControls } from "motion/react"
import { GripVertical, ImageOff, PinIcon, PinOff, Search } from "lucide-react"
import { Author, Work } from "@/types/definitions"
import { TurtleService } from "@/custom/services"
import type { FeaturedPost } from "@/types/custom/workshop-types"

/** Minúsculas y sin tildes: "corazon" encuentra "Corazón" */
const normalize = (value: string) => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').trim()

const BTN = 'inline-flex min-h-control-sm items-center justify-center rounded-md border-2 border-black bg-mizume-secondary text-mizume-secondary-foreground px-4 text-sm font-bold shadow-[3px_3px_0px_0px_rgba(0,0,0,1)]'

export interface PinnedListLabels {
    pinned: string
    unpinned: string
    prev: string
    next: string
    page: string
    pin?: string
    unpin?: string
    /** Placeholder del buscador */
    search?: string
    /** Mensaje cuando la búsqueda no encuentra nada */
    noResults?: string
    /** Mensaje sin destacados */
    emptyPinned?: string
    /** Mensaje sin no destacados */
    emptyUnpinned?: string
    /** Texto accesible del asa de arrastre */
    reorder?: string
}

export interface PinnedListProps<T> {
    /**
     * Controlado: el array lo guarda el padre. Cada cambio (fijar, quitar, reordenar)
     * llega por onItemsChange; así el padre puede guardar una copia y resetear.
     */
    items: T[]
    onItemsChange: (next: T[]) => void
    /** Identificador único del item (la librería lo usa como string) */
    getId: (item: T) => string | number
    /** Criterio de destacado (p. ej. work.home_at !== null) */
    isPinned: (item: T) => boolean
    /** Devuelve el item con el nuevo estado de destacado aplicado */
    setPinned: (item: T, pinned: boolean) => T
    /** Se llama tras cambiar el estado (p. ej. para guardar en el backend) */
    onPinnedChange?: (item: T, pinned: boolean) => void
    /** Contenido de cada fila */
    renderItem: (item: T) => React.ReactNode
    /** Texto accesible del botón de fijar */
    getLabel?: (item: T) => string
    /** Orden opcional de los destacados (p. ej. por home_order) */
    sortPinned?: (a: T, b: T) => number
    /** Orden opcional de los no destacados; sin él, el del array */
    sortUnpinned?: (a: T, b: T) => number
    /** Items por página de los no destacados */
    pageSize?: number
    /**
     * Texto por el que se busca (p. ej. título + autores). Si se pasa, aparece un buscador
     * que filtra SOLO los no destacados; los destacados se muestran siempre.
     */
    getSearchText?: (item: T) => string
    /**
     * Reordenar los destacados arrastrando (solo ellos). Si se pasa, cada destacado
     * lleva un asa. Devuelve el item con su nueva posición aplicada (p. ej. home_order).
     * Los destacados se renumeran 0..n-1 también al fijar / quitar uno.
     */
    setOrder?: (item: T, index: number) => T
    /** Orden final de los destacados: al soltar el arrastre y tras fijar / quitar (para guardar) */
    onReorder?: (pinned: T[]) => void
    labels: PinnedListLabels
    /** Contenedor raíz. Con "contents" las dos secciones pasan a ser hijas del grid del padre */
    className?: string
    /** Sección de destacados (p. ej. "md:order-2" para llevarla a la derecha) */
    pinnedClassName?: string
    /** Sección de no destacados */
    unpinnedClassName?: string
    /** Contenido justo debajo de la lista de destacados (p. ej. botones de guardar / resetear) */
    pinnedFooter?: React.ReactNode
    rowClassName?: string
    /**
     * Bloquea las listas (gris, sin fijar, quitar, arrastrar ni buscar).
     * pinnedFooter sigue activo: desde ahí se desbloquea (p. ej. el botón "Automático").
     */
    locked?: boolean
    /** Aviso que se muestra sobre los destacados mientras está bloqueada */
    lockedNotice?: React.ReactNode
}

interface RowProps {
    id: string
    pinned: boolean
    label: string
    labels: PinnedListLabels
    className?: string
    /** Asa de arrastre (solo destacados reordenables) */
    handle?: React.ReactNode
    children: React.ReactNode
}

/** Forma común de la fila (sobrescribible con rowClassName) */
const ROW = "flex min-h-12 items-center justify-between gap-3 rounded-xl px-4 py-2 text-sm select-none transition-colors duration-300"

/** Estado visual: destacado = opaco y resaltado · no destacado = translúcido y apagado */
const ROW_STATE = {
    pinned: "bg-mizume-secondary text-mizume-secondary-foreground font-semibold shadow-[3px_3px_0px_0px_rgba(0,0,0,1)]",
    unpinned: "bg-accent/40 text-muted-foreground hover:bg-accent/70 hover:text-foreground",
}

function Row({ id, pinned, label, labels, className, handle, children }: RowProps) {
    const action = pinned ? (labels.unpin ?? "Unpin") : (labels.pin ?? "Pin")

    return (
        <PinnedListItem
            id={id}
            customTrigger
            data-pinned={pinned}
            className={`${className ?? ROW} ${pinned ? ROW_STATE.pinned : ROW_STATE.unpinned}`}
        >
            {handle}
            <div className="min-w-0 flex-1">{children}</div>
            <PinnedListTrigger
                aria-label={`${action} ${label}`}
                className="size-control-sm rounded-md cursor-pointer transition-transform duration-300 hover:scale-105 -mr-2 flex shrink-0 items-center justify-center bg-mizume-fourthary text-mizume-tertiary"
            >
                {pinned ? <PinOff  /> : <PinIcon  />}
            </PinnedListTrigger>
        </PinnedListItem>
    )
}

interface SortableRowProps extends Omit<RowProps, "pinned" | "handle"> {
    /** Al soltar el arrastre */
    onDragEnd: () => void
}

/**
 * Destacado reordenable. Reorder.Item (fuera) mueve la fila en el eje Y; PinnedListItem
 * (dentro) conserva su layoutId para la animación entre secciones al fijar / quitar.
 * El arrastre solo empieza desde el asa (dragListener=false): no choca con el botón de fijar.
 * Teclado (de motion): foco en la fila, Espacio para cogerla, flechas para moverla.
 */
function SortableRow({ id, onDragEnd, labels, ...rest }: SortableRowProps) {
    const controls = useDragControls()

    return (
        <Reorder.Item
            as="div"
            value={id}
            dragListener={false}
            dragControls={controls}
            onDragEnd={onDragEnd}
            whileDrag={{ scale: 1.02 }}
            className="rounded-xl outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
        >
            <Row
                {...rest}
                id={id}
                pinned
                labels={labels}
                handle={
                    <span
                        role="presentation"
                        title={labels.reorder ?? "Drag to reorder"}
                        onPointerDown={(e) => controls.start(e)}
                        className="-ml-2 flex h-8 w-5 shrink-0 cursor-grab touch-none items-center justify-center opacity-60 hover:opacity-100 hover-tint active:cursor-grabbing"
                    >
                        <GripVertical className="size-icon" />
                    </span>
                }
            />
        </Reorder.Item>
    )
}

// --- Renderizadores de fila (uno por tipo de entidad) ---

/** Lo mínimo que necesita una fila de obra */
export type PinnedWork = Pick<Work, "id" | "title" | "cover_url" | "home_at" | "home_order"> & {
    authors: Pick<Author, "id" | "name" | "last_name" | "pseudonym">[]
}

/** Nombre visible de un author (mismo criterio que Author::display_name en el backend) */
const authorName = (author: PinnedWork["authors"][number]): string =>
    author.pseudonym || [author.name, author.last_name].filter(Boolean).join(" ")

/** Texto de búsqueda de una obra: título + autores (para getSearchText) */
export const workSearchText = (work: PinnedWork): string =>
    [work.title, ...work.authors.map(authorName)].join(" ")

/** Fila de obra: portada + título + autores */
export function PinnedWorkItem({ work }: { work: PinnedWork }) {
    const authors = work.authors.map(authorName).filter(Boolean).join(", ")

    return (
        <div className="flex min-w-0 items-center gap-3">
            {work.cover_url ? (
                <img
                    src={work.cover_url}
                    alt=""
                    loading="lazy"
                    className="h-14 w-10 shrink-0 rounded-md object-cover"
                />
            ) : (
                <div className="flex h-14 w-10 shrink-0 items-center justify-center rounded-md bg-background text-muted-foreground">
                    <ImageOff className="size-icon" />
                </div>
            )}
            <div className="min-w-0">
                <p className="truncate font-semibold">{work.title}</p>
                {/* Hereda el color de la fila (destacada o no) en vez de fijar uno */}
                {authors && <p className="truncate text-xs font-normal opacity-75">{authors}</p>}
            </div>
        </div>
    )
}

/** Fila de post: sin portada, así que en su hueco va la tortuga; debajo del título, la obra */
export function PinnedPostItem({ post }: { post: Pick<FeaturedPost, "title" | "subject"> }) {
    return (
        <div className="flex min-w-0 items-center gap-3">
            <div className="flex h-14 w-10 shrink-0 items-center justify-center rounded-md bg-background">
                <img src={TurtleService.onPath("smile")} alt="" loading="lazy" className="size-full object-contain p-1" />
            </div>
            <div className="min-w-0">
                <p className="truncate font-semibold">{post.title}</p>
                {post.subject && <p className="truncate text-xs font-normal opacity-75">{post.subject}</p>}
            </div>
        </div>
    )
}

export default function PinnedList<T>({
    items: list,
    onItemsChange: setList,
    getId,
    isPinned,
    setPinned,
    onPinnedChange,
    renderItem,
    getLabel,
    sortPinned,
    sortUnpinned,
    pageSize = 10,
    getSearchText,
    setOrder,
    onReorder,
    labels,
    className,
    pinnedClassName,
    unpinnedClassName,
    pinnedFooter,
    rowClassName,
    locked = false,
    lockedNotice,
}: PinnedListProps<T>) {
    const [page, setPage] = React.useState(0)
    const [query, setQuery] = React.useState("")

    const idOf = (item: T) => String(getId(item))

    /** Orden de los destacados: sortPinned si existe; si no, el orden de la lista */
    const orderPinned = (arr: T[]) => (sortPinned ? [...arr].sort(sortPinned) : arr)

    /** Pone los destacados delante, en su orden, y les aplica su posición (0..n-1) */
    const withOrder = (next: T[]): T[] => {
        if (!setOrder) return next
        const ordered = orderPinned(next.filter(isPinned)).map(setOrder)
        return [...ordered, ...next.filter((item) => !isPinned(item))]
    }

    const pinned = orderPinned(list.filter(isPinned))

    const unpinned = React.useMemo(() => {
        const result = list.filter((item) => !isPinned(item))
        return sortUnpinned ? result.sort(sortUnpinned) : result
    }, [list, isPinned, sortUnpinned])

    // Último orden de los destacados, para avisar al soltar el arrastre
    const pinnedRef = React.useRef(pinned)
    React.useEffect(() => {
        pinnedRef.current = pinned
    })

    // El buscador solo afecta a los no destacados
    const filtered = React.useMemo(() => {
        const term = normalize(query)
        if (!term || !getSearchText) return unpinned
        return unpinned.filter((item) => normalize(getSearchText(item)).includes(term))
    }, [unpinned, query, getSearchText])

    const lastPage = Math.max(0, Math.ceil(filtered.length / pageSize) - 1)
    const current = Math.min(page, lastPage)
    const visible = filtered.slice(current * pageSize, (current + 1) * pageSize)

    const search = (value: string) => {
        setQuery(value)
        setPage(0)
    }

    // Al fijar el último item de una página, se vuelve a la última con contenido
    React.useEffect(() => {
        if (page > lastPage) setPage(lastPage)
    }, [page, lastPage])

    /** inert: ni ratón, ni teclado, ni lector de pantalla dentro de las listas bloqueadas */
    const lock = locked ? { inert: true, "aria-disabled": true, className: "pointer-events-none select-none opacity-50 grayscale" } : { className: "" }

    const toggle = (id: string) => {
        if (locked) return
        const target = list.find((item) => idOf(item) === id)
        if (!target) return

        const pin = !isPinned(target)
        // Al fijar entra el último (sin posición); al quitar, el resto se renumera
        const next = withOrder(list.map((item) => (idOf(item) === id ? setPinned(item, pin) : item)))

        setList(next)
        onPinnedChange?.(target, pin)
        if (setOrder) onReorder?.(orderPinned(next.filter(isPinned)))
    }

    /** Mientras se arrastra: Reorder.Group da los ids en el nuevo orden */
    const reorder = (ids: string[]) => {
        if (!setOrder || locked) return
        const byId = new Map(pinned.map((item) => [idOf(item), item]))
        const ordered = ids.flatMap((id) => byId.get(id) ?? []).map(setOrder)

        setList([...ordered, ...list.filter((item) => !isPinned(item))])
    }

    const row = (item: T) => {
        const id = idOf(item)

        if (setOrder && isPinned(item)) {
            return (
                <SortableRow
                    key={id}
                    id={id}
                    label={getLabel?.(item) ?? id}
                    labels={labels}
                    className={rowClassName}
                    onDragEnd={() => onReorder?.(pinnedRef.current)}
                >
                    {renderItem(item)}
                </SortableRow>
            )
        }

        return (
            <Row
                key={id}
                id={id}
                pinned={isPinned(item)}
                label={getLabel?.(item) ?? id}
                labels={labels}
                className={rowClassName}
            >
                {renderItem(item)}
            </Row>
        )
    }

    return (
        <PinnedListRoot onPinnedChange={toggle} className={className ?? "flex w-full flex-col gap-6"}>
            <PinnedListPinned className={pinnedClassName}>
                {locked && lockedNotice}
                <div {...lock}>
                <PinnedListLabel hide={pinned.length === 0} className="mb-2 text-xs font-bold uppercase tracking-wide text-current">
                    {labels.pinned} ({pinned.length})
                </PinnedListLabel>
                {pinned.length === 0 && <BlocTurtleMessage status="dead" text={labels.emptyPinned ?? "No items"} />}
                {setOrder ? (
                    <Reorder.Group
                        as="div"
                        axis="y"
                        values={pinned.map(idOf)}
                        onReorder={reorder}
                        data-slot="pinned-list-items"
                        className="flex flex-col gap-2"
                    >
                        {pinned.map(row)}
                    </Reorder.Group>
                ) : (
                    <PinnedListItems className="flex flex-col gap-2">
                        {pinned.map(row)}
                    </PinnedListItems>
                )}
                </div>
                {pinnedFooter}
            </PinnedListPinned>

            <PinnedListUnpinned className={unpinnedClassName}>
                <div {...lock}>
                <PinnedListLabel hide={unpinned.length === 0} className="mb-2 text-xs font-medium uppercase tracking-wide text-muted-foreground/70">
                    {labels.unpinned} ({query ? `${filtered.length} / ${unpinned.length}` : unpinned.length})
                </PinnedListLabel>

                {getSearchText && unpinned.length > 0 && (
                    <div className="relative mb-3">
                        <Search className="pointer-events-none absolute left-3 top-1/2 size-icon -translate-y-1/2 opacity-60" aria-hidden="true" />
                        <input
                            type="search"
                            value={query}
                            onChange={(e) => search(e.target.value)}
                            placeholder={labels.search ?? "Search"}
                            aria-label={labels.search ?? "Search"}
                            className="h-control w-full rounded-md bg-input px-3 pl-9 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                        />
                    </div>
                )}

                {unpinned.length === 0 && <BlocTurtleMessage status="dead" text={labels.emptyUnpinned ?? "No items"} />}
                <PinnedListItems className="flex flex-col gap-2">
                    {visible.map(row)}
                </PinnedListItems>

                {query && unpinned.length > 0 && filtered.length === 0 && (
                    <BlocTurtleMessage status="dead" text={labels.noResults ?? "No results"} />
                )}

                {lastPage > 0 && (
                    <nav aria-label={labels.page} className="mt-4 flex items-center justify-center gap-3 sm:gap-5">
                        <button
                            type="button"
                            disabled={current === 0}
                            onClick={() => setPage(current - 1)}
                            className={`${BTN} transition-transform enabled:hover:-translate-y-0.5 disabled:opacity-40 disabled:shadow-none`}
                        >
                            ← {labels.prev}
                        </button>
                        <span aria-current="page" className="text-sm font-bold">
                            {labels.page} {current + 1} / {lastPage + 1}
                        </span>
                        <button
                            type="button"
                            disabled={current === lastPage}
                            onClick={() => setPage(current + 1)}
                            className={`${BTN} transition-transform enabled:hover:-translate-y-0.5 disabled:opacity-40 disabled:shadow-none`}
                        >
                            {labels.next} →
                        </button>
                    </nav>
                )}
                </div>
            </PinnedListUnpinned>
        </PinnedListRoot>
    )
}
