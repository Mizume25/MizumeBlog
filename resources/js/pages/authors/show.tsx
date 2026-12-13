import { Head } from '@inertiajs/react'
import { BREADCRUMBS } from '@/constants/breadcrumb-constants'
import { useLangStore } from '@/store/lang-store'
import UnmoderatedNotice from '@/components/unmoderated-notice'
import { BlocPostReader } from '@/blocs/bloc-post-reader'
import { BlogLayout } from '@/layouts/app'
import { Route } from '@/types'
import { Author, PostBuild, PostRecord } from '@/types/definitions'


interface AuthorsShowProps {
    post: PostRecord,
    build: PostBuild,
    author: Author
}


function AuthorsShow({ post, build, author }: AuthorsShowProps) {

    const lang = useLangStore((l) => l.lang)

    const name = author.name ?? author.last_name ?? author.pseudonym ?? "¿ ... ?"

    const routes: Route[] = [
        {
            label: BREADCRUMBS[lang].authors,
            url: route("authors.index")
        },
        {
            label: name,
            url: route("authors.show", author.slug)
        }
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={name} />
            <BlocPostReader post={post} build={build} header={author.status === "pending" && <UnmoderatedNotice />} />
        </BlogLayout>
    )
}

export default AuthorsShow