/**
 * @fileoverview Navegador de obras: bloque de filtrado + rejilla de FlipWork + paginación.
 * Lo comparten works.index (cada card abre su obra) y el selector de obra de Crear Post (Elegir).
 */

import { BlocContent, BlocLabel, BlocSection, BlocTopLeft, BlocTopRight } from "@/blocs/bloc-filter"
import { FlipWork } from "@/components/flip-work"
import { Pagination } from "@/components/paginator"
import RevertButton from "@/components/revert-buttono"
import SearchSelect from "@/components/search-select"
import { Button } from '@/components/ui/button'
import { DATA_WORK_INDEX } from "@/constants/work-index-constants"
import { DATA_ENTITIES, FilterOrderBy, FilterSearch } from "@/core/desktop/utils-components"
import { WorkFilterAdult, WorkFilterCategory, WorkFilterMedium, WorkFilterTags, WorkIndexMain } from "@/core/desktop/works-index-components"
import { AdultNotice } from "@/blocs/bloc-adult-content"
import { SharedData } from "@/types"
import { usePage } from "@inertiajs/react"
import { TurtleService } from "@/custom/services"
import { useWorkIndex, WorkIndexOptions } from "@/hooks/custom/use-workindex-hook"
import { PaginatedText } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { WorkFilters } from "@/types/custom/work-index-types"
import { Paginated, SeriesFilterOption, Tag, WorkRecord } from "@/types/definitions"
import { Calendar, FilterIcon, Library, PictureInPicture2, RotateCcw, Search, ShieldAlert, Tag as CategoryIcon, Tags } from "lucide-react"
import { ReactNode } from "react"

interface WorksBrowserProps {
    paginated: Paginated<WorkRecord>
    tags: Tag[]
    filters: WorkFilters
    /** Series y universos con obras */
    series: SeriesFilterOption[]
    /** A dónde van los filtros y qué props se recargan (ver useWorkIndex) */
    options?: WorkIndexOptions
    /** Botones bajo los filtros para la obra seleccionada (Elegir…) */
    actions?: (selectWork: WorkRecord | null) => ReactNode
    /** Las cards abren la obra en vez de seleccionarla: sin marco de selección */
    openWork?: boolean
    /** Conserva el estado de la página al paginar (necesario dentro de un diálogo) */
    preserveState?: boolean
}

export const WorksBrowser = ({ paginated, tags, filters, series, options, actions, openWork = false, preserveState }: WorksBrowserProps) => {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_WORK_INDEX[lang]

    const WORK = DATA_ENTITIES[lang].work

    const MEDIUM = DATA.MEDIUM_LABELS

    const { Works, medium, setMedium, mediumOptions, category, onCategory, onFilter,
        onReset, selectTags, onTag, seriesId, setSeriesId, adult, setAdult, orderBy, setOrderBy,
        setOrderRevert, search, setSearch, selectWork, onWork
    } = useWorkIndex(paginated.data, DATA, filters, options)

    const canSeeAdult = usePage<SharedData>().props.adultAccess === "allowed"

    return (
        <>
            <AdultNotice />
            <BlocContent title={DATA.main_title}>
                {/* Izquierda: qué se busca (texto y etiquetas). Derecha: cómo se acota y se ordena, y las acciones */}
                <BlocTopLeft>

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

                    {/* Junto al medio: medio y orden comparten fila */}
                    <BlocLabel
                        icon={Calendar} title={DATA.filter.orderBy.title}
                        titleStyles="title mx-2"
                        sideTitle={<RevertButton onToggle={() => setOrderRevert((r) => !r)} className="bg-btn-info text-btn-info-foreground hover:bg-btn-info-foreground hover:text-btn-info" />}
                    >
                        <FilterOrderBy value={orderBy} onChange={setOrderBy} options={DATA.filter.orderBy.types} />
                    </BlocLabel>

                    <BlocLabel
                        title={DATA.filter.series.label}
                        icon={Library}
                        titleStyles="title ms-2"
                        className="sm:col-span-2"
                    >
                        {/* Solo elige: como los demás, se aplica con el botón */}
                        <SearchSelect
                            label={DATA.filter.series.label}
                            labelClass="sr-only"
                            options={series.map(({ id, name, parent, universe }) => ({ id, name, hint: universe ? DATA.filter.series.universe : parent }))}
                            value={seriesId}
                            onChange={setSeriesId}
                            TEXT={DATA.filter.series}
                            className="gap-0"
                        />
                    </BlocLabel>

                    {canSeeAdult && (
                        <BlocLabel
                            title={DATA.filter.adult.label}
                            icon={ShieldAlert}
                            titleStyles="title ms-2"
                            className="sm:col-span-2"
                        >
                            <WorkFilterAdult DATA={DATA} adult={adult} setAdult={setAdult} />
                        </BlocLabel>
                    )}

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
                        <FlipWork key={work.id} work={work} labels={WORK} keyClass="" labelsClass=""
                            {...(openWork ? { href: route("works.show", work.slug) } : { selectWork, onWork })} />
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
                        spanClass='text-sm font-bold text-mizume-primary-foreground'
                        only={options?.only}
                        preserveState={preserveState}
                    />
                </div>

            </WorkIndexMain>
        </>
    )
}
