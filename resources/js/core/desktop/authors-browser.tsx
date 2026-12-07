/**
 * @fileoverview Navegador de autores: bloque de filtrado + rejilla de AuthorCard + paginación.
 * Lo comparten authors.index (Ver / Editar) y el selector de autor de Crear Post (Elegir).
 */

import { BlocContent, BlocLabel, BlocMain } from "@/blocs/bloc-filter"
import { Button } from "@/components/animate-ui/components/buttons/button"
import AuthorCard from "@/components/card-authors"
import { Pagination } from "@/components/paginator"
import RevertButton from "@/components/revert-buttono"
import { DATA_AUTHOR_INDEX } from "@/constants/authors-index-constants"
import { AuthorsMain, SliderYearAuthor } from "@/core/desktop/authors-index-components"
import { DATA_ENTITIES, FilterOrderBy, FilterSearch } from "@/core/desktop/utils-components"
import { TurtleService } from "@/custom/services"
import { AuthorsIndexOptions, useAuthorsIndex } from "@/hooks/custom/use-authorsindex-hook"
import { PaginatedText } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { AuthorFilter } from "@/types/custom/work-index-types"
import { Author, Paginated } from "@/types/definitions"
import { Calendar, FilterIcon, RotateCcw, Search } from "lucide-react"
import { ReactNode } from "react"

interface AuthorsBrowserProps {
    paginated: Paginated<Author>
    filters: AuthorFilter
    /** A dónde van los filtros y qué props se recargan (ver useAuthorsIndex) */
    options?: AuthorsIndexOptions
    /** Muestra Editar en las tarjetas (solo si no hay cardActions) */
    canEdit?: boolean
    /** Sustituye a Ver / Editar en cada tarjeta (p. ej. "Elegir") */
    cardActions?: (author: Author) => ReactNode
    /** Autor resaltado en la rejilla */
    selectedId?: number | null
    /** Conserva el estado de la página al paginar (necesario dentro de un diálogo) */
    preserveState?: boolean
    /** Texto cuando no hay autores (sin él no se muestra nada, como antes en authors.index) */
    emptyText?: string
}

export const AuthorsBrowser = ({ paginated, filters, options, canEdit = false, cardActions, selectedId = null, preserveState, emptyText }: AuthorsBrowserProps) => {

    const lang = useLangStore((l) => l.lang)
    const AUTHOR = DATA_ENTITIES[lang].author
    const DATA = DATA_AUTHOR_INDEX[lang]

    const { year, setYear, search, setSearch, orderBy, setOrderBy, setOrderRevert, onFilter, onReset, Authors } = useAuthorsIndex(paginated.data, DATA, filters, options);

    return (
        <>
            <BlocContent title={DATA.main_title}>
                <BlocMain>
                    <div className="w-full grid grid-cols-1 lg:grid-cols-[1fr_1fr_auto] items-stretch gap-4">
                        {/* 1. Slider */}
                        <div className="min-w-0">
                            <BlocLabel
                                title={DATA.filter.slider.title}
                                icon={Calendar}
                                titleStyles="title ms-2"
                            >
                                <SliderYearAuthor title={DATA.filter.slider.label} value={year} onValueChange={setYear} />
                            </BlocLabel>
                        </div>

                        {/* 2. Búsqueda */}
                        <div className="min-w-0">
                            <BlocLabel
                                title={DATA.filter.search.label}
                                icon={Search}
                                titleStyles="title ms-2"
                            >
                                <FilterSearch
                                    search={search}
                                    onFilter={onFilter}
                                    setSearch={setSearch}
                                    content="bg-input-border rounded-md p-1"
                                    inputClass="w-full bg-input text-input-foreground placeholder:text-input-placeholder p-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                                    placeholder={DATA.filter.search.placeholder}
                                />
                            </BlocLabel>
                        </div>

                        {/* 3. Acciones */}
                        <div className="flex flex-col justify-center gap-2 lg:w-40">
                            <Button type="button" className="bg-btn-success text-btn-success-foreground cursor-pointer text-md py-6" onClick={onFilter}>
                                <FilterIcon />
                                {DATA.filter.apply}
                            </Button>
                            <Button type="button" variant={"ghost"} className="bg-btn-danger text-btn-danger-foreground  cursor-pointer text-md py-6" onClick={onReset}>
                                <RotateCcw />
                                {DATA.filter.reset}
                            </Button>

                            <div className="flex items-center gap-2">
                                <div className="flex-1">
                                    <FilterOrderBy value={orderBy} onChange={setOrderBy} options={DATA.filter.orderBy.types} />
                                </div>
                                <RevertButton
                                    onToggle={() => setOrderRevert((r) => !r)}
                                    className="bg-btn-info text-btn-info-foreground hover:bg-btn-info-foreground hover:text-btn-info"
                                />
                            </div>
                        </div>
                    </div>
                </BlocMain>
            </BlocContent>
            <AuthorsMain>

                {Authors.map((a) => (
                    <AuthorCard
                        key={a.id}
                        author={a}
                        avatarUrl={a.profile_url}
                        labels={AUTHOR}
                        actions={DATA.actions}
                        canEdit={canEdit}
                        selected={a.id === selectedId}
                    >
                        {cardActions?.(a)}
                    </AuthorCard>
                ))}

                {Authors.length === 0 && emptyText !== undefined && (
                    <div className="col-span-full flex items-center justify-center flex-row gap-5">
                        <p>{emptyText}</p>
                        <img src={TurtleService.onPath("dead")} alt={TurtleService.onName("dead")} className="h-30 w-30" />
                    </div>
                )}

                <div className="col-span-full">
                    <Pagination
                        prevUrl={paginated.prev_page_url}
                        nextUrl={paginated.next_page_url}
                        current={paginated.current_page}
                        last={paginated.last_page}
                        labels={PaginatedText[lang]}
                        spanClass='text-sm font-bold text-mizume-secondary-foreground'
                        only={options?.only}
                        preserveState={preserveState}
                    />
                </div>

            </AuthorsMain>
        </>
    )
}
