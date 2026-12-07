/**
 * @fileoverview Navegador de obras: bloque de filtrado + rejilla de FlipWork + paginación.
 * Lo comparten works.index (Ver / Editar) y el selector de obra de Crear Post (Elegir).
 */

import { BlocContent, BlocLabel, BlocSection, BlocTopLeft, BlocTopRight } from "@/blocs/bloc-filter"
import { FlipWork } from "@/components/flip-work"
import { Pagination } from "@/components/paginator"
import RevertButton from "@/components/revert-buttono"
import { Button } from '@/components/ui/button'
import { DATA_WORK_INDEX } from "@/constants/work-index-constants"
import { DATA_ENTITIES, FilterOrderBy, FilterSearch } from "@/core/desktop/utils-components"
import { WorkFilterCategory, WorkFilterMedium, WorkFilterTags, WorkIndexMain } from "@/core/desktop/works-index-components"
import { TurtleService } from "@/custom/services"
import { useWorkIndex, WorkIndexOptions } from "@/hooks/custom/use-workindex-hook"
import { PaginatedText } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { WorkFilters } from "@/types/custom/work-index-types"
import { Paginated, Tag, WorkRecord } from "@/types/definitions"
import { Calendar, FilterIcon, PictureInPicture2, RotateCcw, Search, Tag as CategoryIcon, Tags } from "lucide-react"
import { ReactNode } from "react"

interface WorksBrowserProps {
    paginated: Paginated<WorkRecord>
    tags: Tag[]
    filters: WorkFilters
    /** A dónde van los filtros y qué props se recargan (ver useWorkIndex) */
    options?: WorkIndexOptions
    /** Botones bajo los filtros para la obra seleccionada (Ver / Editar, Elegir…) */
    actions?: (selectWork: WorkRecord | null) => ReactNode
    /** Conserva el estado de la página al paginar (necesario dentro de un diálogo) */
    preserveState?: boolean
}

export const WorksBrowser = ({ paginated, tags, filters, options, actions, preserveState }: WorksBrowserProps) => {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_WORK_INDEX[lang]

    const WORK = DATA_ENTITIES[lang].work

    const MEDIUM = DATA.MEDIUM_LABELS

    const { Works, medium, setMedium, mediumOptions, category, onCategory, onFilter,
        onReset, selectTags, onTag, orderBy, setOrderBy,
        setOrderRevert, search, setSearch, selectWork, onWork
    } = useWorkIndex(paginated.data, DATA, filters, options)

    return (
        <>
            <BlocContent title={DATA.main_title}>
                <BlocTopLeft>

                    <BlocSection
                        icon={Tags}
                        title={DATA.filter.tag}
                        titleStyles="title ms-2"
                    >
                        <WorkFilterTags
                            DATA={DATA}
                            onTag={onTag}
                            selectTags={selectTags}
                            tags={tags}
                        />
                    </BlocSection>

                    <BlocLabel
                        className="w-full lg:w-[50%]"
                        icon={Calendar} title={DATA.filter.orderBy.title}
                        titleStyles="title mx-2"
                        sideTitle={<RevertButton onToggle={() => setOrderRevert((r) => !r)} className="bg-btn-info text-btn-info-foreground hover:bg-btn-info-foreground hover:text-btn-info" />}
                    >
                        <FilterOrderBy value={orderBy} onChange={setOrderBy} options={DATA.filter.orderBy.types} />
                    </BlocLabel>

                </BlocTopLeft>
                <BlocTopRight>

                    <BlocSection
                        icon={CategoryIcon}
                        title={DATA.filter.category}
                        titleStyles="title ms-2"
                    >
                        <WorkFilterCategory
                            category={category}
                            onCategory={onCategory}
                            DATA={DATA}
                        />
                    </BlocSection>

                    <BlocLabel
                        title={DATA.filter.medium}
                        icon={PictureInPicture2}
                        titleStyles="title ms-2"
                    >
                        <WorkFilterMedium
                            DATA={DATA}
                            MEDIUM={MEDIUM}
                            medium={medium}
                            mediumOptions={mediumOptions}
                            setMedium={setMedium}
                        />
                    </BlocLabel>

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

                    <Button type="button" className="bg-btn-success text-btn-success-foreground cursor-pointer text-md py-6" onClick={onFilter}>
                        <FilterIcon />
                        {DATA.filter.apply}
                    </Button>
                    <Button type="button" variant={"ghost"} className="bg-btn-danger text-btn-danger-foreground  cursor-pointer text-md py-6" onClick={onReset}>
                        <RotateCcw />
                        {DATA.filter.reset}
                    </Button>

                    {actions?.(selectWork)}

                </BlocTopRight>
            </BlocContent>
            <WorkIndexMain>
                {Works.length !== 0 ? (
                    Works.map((work) => (
                        <FlipWork key={work.id} work={work} labels={WORK} keyClass="" labelsClass="" selectWork={selectWork} onWork={onWork} />
                    ))
                ) : (
                    <div className="col-span-full flex items-center justify-center flex-row gap-5">
                        <p>{DATA.err.withOutWorks}</p>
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

            </WorkIndexMain>
        </>
    )
}
