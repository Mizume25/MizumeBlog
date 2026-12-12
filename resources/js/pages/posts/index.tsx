import { Head } from "@inertiajs/react"
import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import { useLangStore } from "@/store/lang-store"
import { BlocContent } from "@/blocs/bloc-filter"
import { DATA_POSTS_INDEX } from "@/constants/posts-index-constants"
import { ROUTE } from "@/constants/routes"
import { PostIndexMain } from "@/core/desktop/post-index-components"
import { BlogLayout } from "@/layouts/app"
import { Route } from "@/types"


function PostIndex() {
  const lang = useLangStore((l) => l.lang)
  const routes: Route[] = [{ label: BREADCRUMBS[lang].posts, url: ROUTE.post.index }]

  return (
    <BlogLayout routes={routes}>
      <Head title={BREADCRUMBS[lang].posts} />
        <BlocContent title={DATA_POSTS_INDEX[lang].main_title}>
          <div>
            
          </div>
        </BlocContent>
      <PostIndexMain>
        <div>

        </div>
      </PostIndexMain>
    </BlogLayout>
  )
}

export default PostIndex