import { POST_CONSTANTS_DATA } from "@/constants/post-constants"
import PostForm from "@/core/forms/post-form"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { PostOutput } from "@/types/custom/post-types"
import { Head } from "@inertiajs/react"


function PostCreate() {


    const lang = useLangStore((l) => l.lang)

    const DATA = POST_CONSTANTS_DATA[lang]

    const routes: Route[] = [
        {
            label: DATA.routes.workshop,
            url: route("panel.workshop")
        },
        {
            label: DATA.routes.posts,
            url: route("panel.workshop.posts"),
        },
        {
            label: DATA.head,
            url: route("panel.posts.create")
        }
    ]

    // TODO: falta la ruta panel.posts.store; cuando exista, enviar aquí (como useAuthorCreate)
    const handleCreate = (values: PostOutput) => {
        console.info('post:create', values)
    }

    return (
        <BlogLayout routes={routes}>
            <Head title={DATA.head} />
            {/* Las props works / workTags / authors (selectores) las lee PostArticleField con usePage */}
            <PostForm DATA={DATA.form} onSubmit={handleCreate} head={DATA.head} submitLabel={DATA.form.submit.create} />
        </BlogLayout>
    )
}

export default PostCreate
