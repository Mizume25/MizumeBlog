/**
 * policies/index: índice público de las políticas de la app (/politicas).
 * Búsqueda en servidor + orden en cliente, igual que authors/index.
 */

import { Head } from "@inertiajs/react"
import { BlocContent, BlocLabel, BlocMain } from "@/blocs/bloc-filter"
import { Button } from "@/components/animate-ui/components/buttons/button"
import { Pagination } from "@/components/paginator"
import RevertButton from "@/components/revert-buttono"
import { DATA_POLICIES_INDEX } from "@/constants/policies-index-constants"
import { ROUTE } from "@/constants/routes"
import { PoliciesMain, PolicyCard } from "@/core/desktop/policies-index-components"
import { FilterOrderBy, FilterSearch } from "@/core/desktop/utils-components"
import { TurtleService } from "@/custom/services"
import { usePoliciesIndex } from "@/hooks/custom/use-policies-index-hook"
import { BlogLayout } from "@/layouts/app"
import { PaginatedText } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { PoliciesIndexProps } from "@/types/custom/policies-index-types"
import { FilterIcon, RotateCcw, Search, Users } from "lucide-react"


function PoliciesIndex({ paginated, filters, canFilter }: PoliciesIndexProps) {

    const lang = useLangStore((l) => l.lang)
    const DATA = DATA_POLICIES_INDEX[lang]

    const { search, setSearch, audience, setAudience, orderBy, setOrderBy, setOrderRevert, onFilter, onReset, Policies } = usePoliciesIndex(paginated.data, filters)

    const routes: Route[] = [
        {
            label: DATA.breadcrumb,
            url: ROUTE.policies.index,
        },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={DATA.breadcrumb} />
            <BlocContent title={DATA.main_title}>
                <BlocMain>
                    <div className="w-full grid grid-cols-1 lg:grid-cols-[1fr_auto] items-stretch gap-4">
                        {/* 1. Búsqueda */}
                        <div className="flex min-w-0 flex-col gap-4">
                            <BlocLabel title={DATA.filter.search.label} icon={Search} titleStyles="title ms-2">
                                <FilterSearch
                                    search={search}
                                    setSearch={setSearch}
                                    onFilter={onFilter}
                                    content="bg-input-border rounded-md p-1"
                                    inputClass="w-full bg-input text-input-foreground placeholder:text-input-placeholder p-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                                    placeholder={DATA.filter.search.placeholder}
                                />
                            </BlocLabel>

                            {/* Público: solo para quien ve los dos. Se aplica con el botón, como la búsqueda */}
                            {canFilter && (
                                <BlocLabel title={DATA.filter.audience.label} icon={Users} titleStyles="title ms-2">
                                    <select
                                        aria-label={DATA.filter.audience.label}
                                        value={audience}
                                        onChange={(e) => setAudience(e.target.value as typeof audience)}
                                        className="w-full cursor-pointer rounded-md border-4 border-input-border bg-input p-2 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                                    >
                                        {DATA.filter.audience.options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                                    </select>
                                </BlocLabel>
                            )}
                        </div>

                        {/* 2. Acciones */}
                        <div className="flex flex-col justify-center gap-2 lg:w-40">
                            <Button type="button" className="bg-btn-success text-btn-success-foreground cursor-pointer text-md py-6" onClick={onFilter}>
                                <FilterIcon />
                                {DATA.filter.apply}
                            </Button>
                            <Button type="button" variant={"ghost"} className="bg-btn-danger text-btn-danger-foreground cursor-pointer text-md py-6" onClick={onReset}>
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

            <PoliciesMain>
                {Policies.map((p) => (
                    <PolicyCard key={p.id} policy={p} labels={DATA.card} showAudience={canFilter} />
                ))}

                {Policies.length === 0 && (
                    <div className="col-span-full flex items-center justify-center flex-row gap-5">
                        <p>{DATA.empty}</p>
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
                        spanClass="text-sm font-bold text-mizume-secondary-foreground"
                    />
                </div>
            </PoliciesMain>
        </BlogLayout>
    )
}

export default PoliciesIndex
