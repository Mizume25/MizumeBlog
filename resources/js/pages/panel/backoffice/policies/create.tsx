/**
 * panel/backoffice/policies/create: crea una política con el mismo PostForm que un post, sin obra ni autor.
 * Al crear se pasa a editarla (panel.posts.edit).
 */

import { POST_CONSTANTS_DATA } from "@/constants/post-constants"
import PostForm from "@/core/forms/post-form"
import usePostForm from "@/hooks/custom/forms/use-post-form"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { PostProps } from "@/types/custom/post-types"
import { Head } from "@inertiajs/react"

function PolicyCreate({ minPublishLength }: Pick<PostProps, "minPublishLength">) {

    const lang = useLangStore((l) => l.lang)

    const DATA = POST_CONSTANTS_DATA[lang]

    const { formRef, processing, handleSubmit } = usePostForm({ storeUrl: route("panel.backoffice.policies.store") })

    const routes: Route[] = [
        { label: DATA.routes.backoffice, url: route("panel.backoffice") },
        { label: DATA.routes.policies, url: route("panel.backoffice.policies") },
        { label: DATA.policy.head, url: route("panel.backoffice.policies.create") },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={DATA.policy.head} />
            <PostForm
                ref={formRef}
                DATA={{ ...DATA.form, ...DATA.policy.form }}
                onSubmit={handleSubmit}
                processing={processing}
                head={DATA.policy.head}
                submitLabel={DATA.form.submit.create}
                article={false}
                policy
                defaultValues={{ audience: "users" }}
                minPublishLength={minPublishLength}
            />
        </BlogLayout>
    )
}

export default PolicyCreate
