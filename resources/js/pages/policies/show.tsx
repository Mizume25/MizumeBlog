/**
 * policies/show: política de la app (post policies), por su code (/politicas/{code}).
 * Mismo lector que legality/show.
 */

import { BlocPostReader } from '@/blocs/bloc-post-reader'
import { BlogLayout } from '@/layouts/app'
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

    const routes: Route[] = [
        {
            label: title,
            url: route("policies.show", code)
        },
    ]

    return (
        <BlogLayout routes={routes}>
            <BlocPostReader post={post} build={build} />
        </BlogLayout>
    )
}

export default PolicyShow
