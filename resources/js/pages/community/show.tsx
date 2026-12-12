import { Head } from '@inertiajs/react'
import { BREADCRUMBS } from '@/constants/breadcrumb-constants'
import { useLangStore } from '@/store/lang-store'
import { BlocPostReader } from '@/blocs/bloc-post-reader'
import { BlogLayout } from '@/layouts/app'
import { Route } from '@/types'
import { PostBuild, PostRecord } from '@/types/definitions'

interface CommunityShowProps {
    post: PostRecord,
    build: PostBuild
}

/** community/show: página única de la comunidad leída por secciones */
function CommunityShow({ post, build }: CommunityShowProps) {
    const lang = useLangStore((l) => l.lang)
    const routes: Route[] = [{ label: BREADCRUMBS[lang].community, url: route("community") }]

    return (
        <BlogLayout routes={routes}>
            <Head title={BREADCRUMBS[lang].community} />
            <BlocPostReader post={post} build={build} />
        </BlogLayout>
    )
}

export default CommunityShow
