import { Head } from '@inertiajs/react'
import { BREADCRUMBS } from '@/constants/breadcrumb-constants'
import { useLangStore } from '@/store/lang-store'
import { BlocSitePage, SitePageProps } from '@/blocs/bloc-site-page'
import { BlogLayout } from '@/layouts/app'
import { Route } from '@/types'

/** community/show: página única de la comunidad leída por secciones */
function CommunityShow(page: SitePageProps) {
    const lang = useLangStore((l) => l.lang)
    const routes: Route[] = [{ label: BREADCRUMBS[lang].community, url: route("community") }]

    return (
        <BlogLayout routes={routes}>
            <Head title={BREADCRUMBS[lang].community} />
            <BlocSitePage {...page} />
        </BlogLayout>
    )
}

export default CommunityShow
