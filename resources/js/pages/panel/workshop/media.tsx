/**
 * panel/workshop/media: mediateca con filtros por nombre, artista, obra y tipo
 */

import { Head } from "@inertiajs/react"
import { DATA_WORKSHOP } from "@/constants/workshop-constants"
import MediaLibrary from "@/core/library/media-library"
import WorkShopLayout from "@/layouts/app/workshop-layout"
import { useLangStore } from "@/store/lang-store"
import { WorkShopMediaProps } from "@/types/custom/workshop-types"

function WorkShopMedia({ paginated, works, filters }: WorkShopMediaProps) {

    const lang = useLangStore((l) => l.lang)

    return (
        <>
            <Head title={DATA_WORKSHOP[lang].heads.media} />
            <MediaLibrary files={paginated.data} paginated={paginated} works={works} filters={filters} />
        </>
    )
}

WorkShopMedia.layout = WorkShopLayout

export default WorkShopMedia
