import { Head } from '@inertiajs/react'
import { BlocSitePage, SitePageProps } from '@/blocs/bloc-site-page'
import { BlogLayout } from '@/layouts/app'
import { LegalAnnounceButton } from '@/core/desktop/legal-notice-components'
import { useLangStore } from '@/store/lang-store'
import { Route } from '@/types'


interface LegalityShowProps extends SitePageProps {
    code: string,
    title: string,
    /** "Y-m-d": la portada avisa del cambio hasta ese día. null = sin aviso */
    announcedUntil: string | null,
}


function LegalityShow({ code, title, announcedUntil, ...page }: LegalityShowProps) {

    const lang = useLangStore((l) => l.lang)

    const routes: Route[] = [
        {
            label: title,
            url: route("legality.show", code)
        },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={title} />
            {/* source solo llega a los administradores */}
            {page.source && <LegalAnnounceButton postId={page.post.id} until={announcedUntil} lang={lang} />}
            <BlocSitePage {...page} />
        </BlogLayout>
    )
}

export default LegalityShow