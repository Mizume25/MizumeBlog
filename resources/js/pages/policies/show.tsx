/**
 * policies/show: política de la app (post policies), por su code (/politicas/{code}).
 * Mismo lector que legality/show; la miga enlaza al índice de políticas.
 */

import { Head } from '@inertiajs/react'
import { BlocPostReader } from '@/blocs/bloc-post-reader'
import { DATA_POLICIES_INDEX } from '@/constants/policies-index-constants'
import { ROUTE } from '@/constants/routes'
import { BlogLayout } from '@/layouts/app'
import { useLangStore } from '@/store/lang-store'
import { Route } from '@/types'
import { PostBuild, PostRecord } from '@/types/definitions'


interface PolicyShowProps {
    post: PostRecord,
    build: PostBuild,
    code: string,
    /** Título en el idioma activo */
    title: string,
}


function PolicyShow({ post, build, code, title }: PolicyShowProps) {

    const lang = useLangStore((l) => l.lang)
    const DATA = DATA_POLICIES_INDEX[lang]

    const routes: Route[] = [
        {
            label: DATA.breadcrumb,
            url: ROUTE.policies.index,
        },
        {
            label: title,
            url: route("policies.show", code),
        },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={title} />
            <BlocPostReader post={post} build={build} />
        </BlogLayout>
    )
}

export default PolicyShow
