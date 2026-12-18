/**
 * panel/workshop/posts: posts del usuario (PanelController::posts).
 * Búsqueda, estado y orden se eligen y se aplican con el botón Aplicar; cambiar el orden quita el filtrado.
 */

import { Head } from "@inertiajs/react"
import { DATA_WORKSHOP, DATA_WORKSHOP_FEATURED } from "@/constants/workshop-constants"
import WorkShopLayout from "@/layouts/app/workshop-layout"
import { useLangStore } from "@/store/lang-store"
import { WorkShopPostsProps } from "@/types/custom/workshop-types"
import { WorkShopPostActions, WorkShopPostsMain } from "@/core/desktop/workshop-components"
import { FeaturedPostsPanel } from "@/core/desktop/workshop-featured-components"
import { InfoPanel, InfoTable } from "@/blocs/bloc-info"
import { Pagination } from "@/components/paginator"
import { PaginatedText } from "@/lib/utils"
import WorkShopPostHok from "@/hooks/custom/use-workshoppost"




function WorkShopPosts({ paginated , stats, filter, featured, featuredPosts }: WorkShopPostsProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_WORKSHOP[lang]

    const { search , setSearch, onFilter, postTab , setPostTab , order, setOrder, onReset} = WorkShopPostHok(filter)

    return (
        <>
            <Head title={DATA.heads.posts} />
            <WorkShopPostsMain >
                <div className="flex w-full flex-col gap-4 min-[1800px]:flex-row min-[1800px]:items-stretch mb-5">
                    {/* Métricas y acciones en filas separadas; solo comparten fila si caben sin cortar textos */}
                    <div className="min-w-0 flex-1">
                        <InfoPanel stats={stats} lang={lang} />
                    </div>

                    {/* Acciones: una fila de 4; en pantallas estrechas, 2 × 2 */}
                    <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 min-[1800px]:w-2xl">
                        <WorkShopPostActions lang={lang} />
                    </div>
                </div>

                <FeaturedPostsPanel summary={featured} posts={featuredPosts} TEXT={DATA_WORKSHOP_FEATURED[lang]} />

                <div className="w-full flex flex-col gap-4 bg-mizume-secondary p-5 rounded-2xl">
                    <InfoTable lang={lang} posts={paginated.data} TEXT={DATA}  onFilter={onFilter} search={search} setSearch={setSearch} postTab={postTab} setPostTab={setPostTab} order={order} setOrder={setOrder} onReset={onReset} trash={stats.trash} />

                    <div>
                        <Pagination
                            prevUrl={paginated.prev_page_url}
                            nextUrl={paginated.next_page_url}
                            current={paginated.current_page}
                            last={paginated.last_page}
                            labels={PaginatedText[lang]}
                            spanClass='text-sm font-bold text-mizume-secondary-foreground'
                            
                        />
                    </div>
                </div>
            </WorkShopPostsMain>
        </>
    )
}

WorkShopPosts.layout = WorkShopLayout

export default WorkShopPosts
