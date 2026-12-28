/**
 * @fileoverview Pestaña Series del taller: buscador y tarjetas de universos y series
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { Pagination } from "@/components/paginator"
import { DATA_SERIES_TYPE } from "@/constants/series-constants"
import { StatusBadge } from "@/core/forms/work-form"
import { Lang } from "@/store/lang-store"
import { SeriesListItem } from "@/types/custom/series-types"
import { Paginated } from "@/types/definitions"
import { Link } from "@inertiajs/react"
import { Filter, Library, Pencil, Plus, RotateCcw, Search } from "lucide-react"
import { FormEvent } from "react"

type Text = DATA_SERIES_TYPE["index"]

const RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const BTN = `min-h-control flex cursor-pointer items-center justify-center gap-2 rounded-md px-4 text-sm font-bold transition-colors hover-tint ${RING}`

interface SeriesFilterProps {
    search: string
    setSearch: (value: string) => void
    onApply: (event: FormEvent) => void
    onReset: () => void
    TEXT: Text
}

export const SeriesFilter = ({ search, setSearch, onApply, onReset, TEXT }: SeriesFilterProps) => (
    <div className="mb-6 flex flex-col gap-3 rounded-2xl bg-mizume-fourthary p-4 text-mizume-fourthary-foreground lg:flex-row lg:items-center">
        <form onSubmit={onApply} role="search" className="flex flex-1 flex-col gap-3 sm:flex-row">
            <div className="relative flex-1">
                <Search aria-hidden className="pointer-events-none absolute left-3 top-1/2 size-icon -translate-y-1/2 text-input-foreground" />
                <input
                    type="search"
                    value={search}
                    maxLength={100}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder={TEXT.search}
                    aria-label={TEXT.search}
                    className={`h-control w-full rounded-md bg-input pl-9 pr-3 text-input-foreground placeholder:text-input-placeholder ${RING}`}
                />
            </div>
            <div className="flex flex-wrap gap-3">
                <button type="submit" className={`${BTN} flex-1 bg-btn-success text-btn-success-foreground`}><Filter className="size-icon" aria-hidden /> {TEXT.apply}</button>
                <button type="button" onClick={onReset} className={`${BTN} flex-1 bg-btn-danger text-btn-danger-foreground`}><RotateCcw className="size-icon" aria-hidden /> {TEXT.reset}</button>
            </div>
        </form>
        <Link href={route("panel.series.create")} className={`${BTN} bg-mizume-tertiary text-mizume-tertiary-foreground`}>
            <Plus className="size-icon" aria-hidden /> {TEXT.create}
        </Link>
    </div>
)

interface SeriesGridProps {
    paginated: Paginated<SeriesListItem>
    filtered: boolean
    lang: Lang
    TEXT: Text
}

export const SeriesGrid = ({ paginated, filtered, lang, TEXT }: SeriesGridProps) => {
    if (!paginated.data.length) {
        return <BlocTurtleMessage status="dead" text={filtered ? TEXT.noResults : TEXT.empty} />
    }

    return (
        <>
            <ul className="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">
                {paginated.data.map((item) => <SeriesCard key={item.id} item={item} lang={lang} TEXT={TEXT} />)}
            </ul>
            <Pagination
                prevUrl={paginated.prev_page_url}
                nextUrl={paginated.next_page_url}
                current={paginated.current_page}
                last={paginated.last_page}
                labels={TEXT.pagination}
                spanClass="text-sm font-bold text-mizume-primary-foreground"
            />
        </>
    )
}

const SeriesCard = ({ item, lang, TEXT }: { item: SeriesListItem, lang: Lang, TEXT: Text }) => (
    <li className="flex min-w-0 gap-4 rounded-2xl bg-mizume-secondary p-4 text-mizume-secondary-foreground">
        <span className="flex aspect-2/3 w-20 shrink-0 items-center justify-center self-start overflow-hidden rounded-lg bg-black/20">
            {item.cover_url
                ? <img src={item.cover_url} alt="" loading="lazy" className="h-full w-full object-cover" />
                : <Library className="size-7 opacity-60" aria-hidden />}
        </span>
        <div className="flex min-w-0 flex-1 flex-col gap-2">
            <div>
                <p className="text-xs opacity-85">{item.children.length ? TEXT.universe : `${TEXT.series} · ${TEXT.works(item.works_count)}`}</p>
                <h2 className="break-words text-title-block font-bold">{item.name}</h2>
            </div>
            {item.children.length > 0 && (
                <ul className="flex flex-col gap-0.5 text-sm">
                    {item.children.map((child) => (
                        <li key={child.id} className="break-words">{child.name} <span className="opacity-85">· {TEXT.works(child.works_count)}</span></li>
                    ))}
                </ul>
            )}
            <div className="mt-auto flex flex-wrap items-center justify-between gap-2 pt-1">
                <StatusBadge status={item.status} lang={lang} />
                <Link href={route("panel.series.edit", item.id)} aria-label={`${TEXT.edit} ${item.name}`} className={`${BTN} bg-mizume-tertiary px-3 text-mizume-tertiary-foreground`}>
                    <Pencil className="size-icon" aria-hidden /> {TEXT.edit}
                </Link>
            </div>
        </div>
    </li>
)
