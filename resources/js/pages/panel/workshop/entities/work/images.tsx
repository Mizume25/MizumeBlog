import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import { WORK_IMAGES_CONSTANTS } from "@/constants/work-images-constants"
import { ImageSection, ImagesApplyBar } from "@/core/desktop/work-images-components"
import useWorkImages from "@/hooks/custom/use-work-images"
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { WorkImagesProps } from "@/types/custom/work-images-types"
import { Head } from "@inertiajs/react"

/**
 * panel/workshop/entities/work/images: portadas y fotos de varias fichas a la vez.
 * Se llega aquí después de importar un CSV (que no lleva imágenes), con las obras y los autores creados.
 * Todo se elige en local y se guarda con un solo «Aplicar cambios».
 */
function WorkImages({ works, authors }: WorkImagesProps) {
    const lang = useLangStore((l) => l.lang)
    const T = WORK_IMAGES_CONSTANTS[lang]
    const images = useWorkImages(T)

    const routes: Route[] = [
        { label: BREADCRUMBS[lang].workshop, url: route("panel.workshop") },
        { label: T.head, url: route("panel.works.images", { works: works.map((w) => w.id), authors: authors.map((a) => a.id) }) },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={T.head} />
            <div className="bg-secondary text-secondary-foreground border-border/50 mx-auto flex w-full max-w-7xl flex-col gap-8 rounded-lg border p-4 shadow-lg sm:p-8">
                <div className="flex flex-col gap-3">
                    <h1 className="form_title">{T.head}</h1>
                    <p className="max-w-3xl text-sm opacity-80">{T.intro}</p>
                    <p className="text-xs opacity-85">{T.rules}</p>
                </div>

                {works.length + authors.length === 0
                    ? <BlocTurtleMessage status="dead" text={T.none} />
                    : <>
                        <ImageSection T={T} title={T.works} kind="covers" entities={works} images={images} />
                        <ImageSection T={T} title={T.authors} kind="profiles" entities={authors} images={images} />
                        <ImagesApplyBar T={T} images={images} />
                    </>}
            </div>
        </BlogLayout>
    )
}

export default WorkImages
