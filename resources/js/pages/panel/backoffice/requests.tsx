/**
 * panel/backoffice/requests: usuarios que piden ser editores. Se aceptan o rechazan aquí mismo.
 * Las pendientes, primero y por orden de llegada.
 */

import { Head } from "@inertiajs/react"
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { Pagination } from "@/components/paginator"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { EDITOR_REQUEST_DATA } from "@/constants/editor-request-constants"
import { EditorRequestCard } from "@/core/desktop/editor-request-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { PaginatedText } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { BackofficeRequestsProps } from "@/types/custom/editor-request-types"

function BackofficeRequests({ paginated, replyMax }: BackofficeRequestsProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = EDITOR_REQUEST_DATA[lang]

    return (
        <>
            <Head title={DATA_BACKOFFICE[lang].heads.requests} />
            <WorkShopMain>
                <header className="md:col-span-2 flex flex-col gap-1 rounded-2xl bg-mizume-secondary p-5 text-mizume-secondary-foreground">
                    <h1 className="text-title-page font-bold">{DATA.backoffice.title}</h1>
                    <p className="text-sm opacity-90">{DATA.backoffice.intro}</p>
                </header>

                {paginated.data.length === 0
                    ? <BlocTurtleMessage status="smile" text={DATA.backoffice.empty} className="md:col-span-2 text-mizume-primary-foreground" />
                    : (
                        <ul className="md:col-span-2 grid grid-cols-1 gap-4 xl:grid-cols-2">
                            {paginated.data.map((request) => <EditorRequestCard key={request.id} request={request} replyMax={replyMax} DATA={DATA} />)}
                        </ul>
                    )}

                <div className="md:col-span-2">
                    <Pagination
                        prevUrl={paginated.prev_page_url}
                        nextUrl={paginated.next_page_url}
                        current={paginated.current_page}
                        last={paginated.last_page}
                        labels={PaginatedText[lang]}
                        spanClass='text-sm font-bold text-mizume-primary-foreground'
                    />
                </div>
            </WorkShopMain>
        </>
    )
}

BackofficeRequests.layout = BackofficeLayout

export default BackofficeRequests
