import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { Terms } from "@/components/ui/terms"
import { DATA_WORK_INDEX_TYPE } from "@/constants/work-index-constants"
import { Tag } from "@/types/definitions"
import { ChevronLeft, ChevronRight, Tags } from "lucide-react"
import { useMemo, useState } from "react"
import useClientPages from "@/hooks/custom/use-client-pages"
import { Highlight } from '@/components/animate-ui/primitives/effects/highlight'
import { AdultFilter, CategorySelect, MEDIUM_VALUES_TYPE } from "@/types/custom/work-index-types"
import {
    Button as AriaButton,
    ListBox,
    ListBoxItem,
    Popover,
    Select,
    SelectionIndicator,
    SelectValue,
} from '@animate-ui/react/primitives/react-aria';
interface WorkIndexMainProps {
    children: React.ReactNode
}
export const WorkIndexMain = ({ children }: WorkIndexMainProps) => {
    return (
        // Según el hueco real (@container), que cambia con el menú lateral abierto. En ordenador la card enseña portada y datos
        // a la vez y necesita más ancho para la tercera columna
        <div className="@container mx-auto w-full max-w-8xl">
            <div className="grid grid-cols-1 gap-8 rounded-2xl bg-mizume-primary p-5 sm:p-6 @xl:grid-cols-2 @4xl:grid-cols-3 desktop:@4xl:@max-[1100px]:grid-cols-2">
                {children}
            </div>
        </div>
    )
}


interface WorkFilterTags {
    tags: Tag[],
    selectTags: number[],
    onTag: (id: number, checked: boolean) => void,
    DATA: DATA_WORK_INDEX_TYPE,
}

/** Etiquetas sin marcar por página del filtro */
const TAGS_PER_PAGE = 6

/** Sin mayúsculas ni tildes: «clasicos» encuentra «Clásicos» */
const tagKey = (value: string) => value.toLowerCase().normalize("NFD").replace(/\p{M}/gu, "").trim()

const PAGER_BTN = "flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-full border-2 border-black bg-mizume-secondary text-mizume-secondary-foreground shadow-[2px_2px_0px_0px_rgba(0,0,0,1)] transition-transform hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-40 disabled:shadow-none disabled:hover:translate-y-0"

interface TagPagerProps {
    page: number,
    last: number,
    prev: () => void,
    next: () => void,
    labels: DATA_WORK_INDEX_TYPE["filter"]["tagPages"],
}

/** ← 1 / 4 → : solo si hay más de una página */
const TagPager = ({ page, last, prev, next, labels }: TagPagerProps) => {
    if (last <= 1) return null

    return (
        <nav aria-label={labels.page} className="flex w-full items-center justify-center gap-3">
            <button type="button" onClick={prev} disabled={page === 0} aria-label={labels.prev} title={labels.prev} className={PAGER_BTN}>
                <ChevronLeft size={16} aria-hidden />
            </button>
            <span aria-live="polite" className="title text-sm font-bold">{page + 1} / {last}</span>
            <button type="button" onClick={next} disabled={page === last - 1} aria-label={labels.next} title={labels.next} className={PAGER_BTN}>
                <ChevronRight size={16} aria-hidden />
            </button>
        </nav>
    )
}

/**
 * Etiquetas de las obras de la página actual: buscador arriba, de 6 en 6 y paginador abajo, todo en el
 * cliente (sin peticiones; el filtro de obras sigue aplicándose con Aplicar). Las marcadas salen aparte y todas.
 * Buscar u obtener otra página de obras (otras etiquetas) vuelve a la primera página.
 */
export const WorkFilterTags = ({ DATA, onTag, selectTags, tags }: WorkFilterTags) => {
    const [query, setQuery] = useState("")

    const available = useMemo(() => {
        const needle = tagKey(query)

        return tags.filter((t) => !selectTags.includes(t.id) && (needle === "" || tagKey(t.name).includes(needle)))
    }, [tags, selectTags, query])

    // Clave nueva al buscar o al llegar otras etiquetas; marcar una no la cambia
    const resetKey = useMemo(() => ({ tags, query }), [tags, query])
    const pages = useClientPages(available, TAGS_PER_PAGE, resetKey)
    const SEARCH = DATA.filter.tagSearch

    if (tags.length === 0) return <BlocTurtleMessage status="dead" text={DATA.err.withOutTags} className="p-2" imageClassName="h-20 w-20" />

    return (
        <div className="flex flex-wrap gap-2">
            <label className="mb-1 w-full rounded-md bg-input-border p-1">
                <span className="sr-only">{SEARCH.label}</span>
                <input
                    type="search"
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    placeholder={SEARCH.placeholder}
                    className="w-full rounded-md bg-input p-2 text-sm text-input-foreground outline-none placeholder:text-input-placeholder focus-visible:ring-2 focus-visible:ring-input-focus"
                />
            </label>

            {available.length === 0 && query !== "" && <p className="title w-full text-sm italic opacity-80">{SEARCH.empty}</p>}

            {pages.visible.map((t) => (
                <Terms
                    key={t.id}
                    id={t.id}
                    value={t.name}
                    onCheckedChange={onTag}
                    className="flex max-w-full wrap-anywhere items-center gap-2 rounded-md px-2 py-1 bg-tag-accent text-tag-accent-foreground cursor-pointer"
                />
            ))}

            <div className="mt-1 w-full">
                <TagPager page={pages.page} last={pages.last} prev={pages.prev} next={pages.next} labels={DATA.filter.tagPages} />
            </div>

            <div className="bg-mizume-tertiary w-full h-1 rounded-xl mx-10 mt-4" ></div>
            <div className="flex flex-row items-center justify-start">
                <Tags className="title" />
                <h2 className="title ms-2">{DATA.filter.selectTag}</h2>
            </div>
            <div className="flex flex-wrap gap-2">
                {tags.map((t) => {
                    if (!selectTags.includes(t.id)) return;
                    return (
                        <Terms
                            key={t.id}
                            id={t.id}
                            value={t.name}
                            checked={selectTags.includes(t.id)}
                            onCheckedChange={onTag}
                            className="flex max-w-full wrap-anywhere items-center gap-2 rounded-md px-2 py-1 bg-tag-accent text-tag-accent-foreground cursor-pointer"
                        />
                    )
                }
                )

                }
            </div>
        </div>
    )
}

interface WorkFilterCategoryProps {
    category: CategorySelect,
    onCategory: (v: CategorySelect) => void,
    DATA: DATA_WORK_INDEX_TYPE,
}

export const WorkFilterCategory = ({ category, onCategory, DATA }: WorkFilterCategoryProps) => {
    return (
        <div className="bg-item rounded-md p-2 flex flex-row flex-wrap">
            <Highlight
                value={category}
                onValueChange={(v) => onCategory(v as CategorySelect)}
                className="inset-0 rounded-lg bg-item-active border-2 border-item-border"
            >
                {DATA.NAV_VALUES.map((c) => (
                    <button
                        key={c}
                        data-value={c}
                        className="px-3 py-1 cursor-pointer whitespace-nowrap shrink-0 text-item-foreground capitalize"
                    >
                        {DATA.NAV_LABELS[c]}
                    </button>
                ))}
            </Highlight>
        </div>
    )
}


interface WorkFilterMediumProps {
    medium: MEDIUM_VALUES_TYPE,
    DATA: DATA_WORK_INDEX_TYPE,
    mediumOptions: MEDIUM_VALUES_TYPE[],
    MEDIUM: Record<MEDIUM_VALUES_TYPE, string>,
    setMedium: (v: MEDIUM_VALUES_TYPE) => void,
}

export const WorkFilterMedium = ({ DATA, MEDIUM, medium, mediumOptions, setMedium }: WorkFilterMediumProps) => {
    return (
        <Select
            aria-label={DATA.filter.medium}
            value={medium}
            onChange={(key) => key && setMedium(key as MEDIUM_VALUES_TYPE)}
        >
            <AriaButton className="w-full text-left capitalize bg-input text-input-foreground p-2 rounded-xl cursor-pointer outline-none focus-visible:ring-2 focus-visible:ring-input-focus">
                <SelectValue />
            </AriaButton>
            <Popover placement="bottom start" offset={4} className="w-(--trigger-width)">
                <ListBox className={`bg-popover text-popover-foreground p-2 rounded-xl`} >
                    {mediumOptions.map((key) => (
                        <ListBoxItem key={key} id={key} textValue={MEDIUM[key]} className={`capitalize outline-none  py-2 bg-popover cursor-pointer  text-item-foreground flex flex-row-reverse justify-center items-center data-focused:bg-item-hover data-selected:text-item-active-foreground`}>
                            {MEDIUM[key]}
                            <SelectionIndicator animation="pop">✓</SelectionIndicator>
                        </ListBoxItem>
                    ))}
                </ListBox>
            </Popover>
        </Select>
    )
}


const ADULT_FILTERS: AdultFilter[] = ["all", "safe", "explicit"]

interface WorkFilterAdultProps {
    DATA: DATA_WORK_INDEX_TYPE,
    adult: AdultFilter,
    setAdult: (v: AdultFilter) => void,
}

/** «Todo / Sin contenido explícito / Solo contenido explícito». Solo elige: se aplica con el botón */
export const WorkFilterAdult = ({ DATA, adult, setAdult }: WorkFilterAdultProps) => {
    const OPTIONS = DATA.filter.adult.options

    return (
        <Select
            aria-label={DATA.filter.adult.label}
            value={adult}
            onChange={(key) => key && setAdult(key as AdultFilter)}
        >
            <AriaButton className="w-full text-left bg-input text-input-foreground p-2 rounded-xl cursor-pointer outline-none focus-visible:ring-2 focus-visible:ring-input-focus">
                <SelectValue />
            </AriaButton>
            <Popover placement="bottom start" offset={4} className="w-(--trigger-width)">
                <ListBox className={`bg-popover text-popover-foreground p-2 rounded-xl`} >
                    {ADULT_FILTERS.map((key) => (
                        <ListBoxItem key={key} id={key} textValue={OPTIONS[key]} className={`outline-none py-2 bg-popover cursor-pointer text-item-foreground flex flex-row-reverse justify-center items-center data-focused:bg-item-hover data-selected:text-item-active-foreground`}>
                            {OPTIONS[key]}
                            <SelectionIndicator animation="pop">✓</SelectionIndicator>
                        </ListBoxItem>
                    ))}
                </ListBox>
            </Popover>
        </Select>
    )
}


interface WorkFilterSearchProps {
    search: string,
    setSearch: (v: string) => void,
    onFilter: () => void,
    placeholder: string
}


export const WorkFilterSearch = ({ search, setSearch, onFilter , placeholder }: WorkFilterSearchProps) => {
    return (
        <div className="bg-input-border rounded-md p-1">
            <input
                type="search"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                onKeyDown={(e) => e.key === "Enter" && onFilter()}
                placeholder={placeholder}
                className="w-full bg-input text-input-foreground placeholder:text-input-placeholder p-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
            />
        </div>
    )
}