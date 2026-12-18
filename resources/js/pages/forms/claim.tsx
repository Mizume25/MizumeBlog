import { CLAIM_FORM_CONSTANTS } from "@/constants/claim-form-constants"
import ClaimForm from "@/core/forms/claim-form"
import useClaimCreate from "@/hooks/custom/forms/use-claim-create"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { ClaimCreateProps } from "@/types/custom/claims-types"
import { Head } from "@inertiajs/react"

/**
 * forms/claim: reclamación pública de un post, una obra (y su portada) u otra página (también para invitados).
 * Se entra desde el sidebar (eligiendo aquí), desde un post (?post={id}) o desde una obra (?work={id}).
 * Solo envía: la reclamación se recibe y se resuelve en panel/backoffice/claims.
 */
function ClaimCreate({ posts, post, works, work, site, media, claimant, limits }: ClaimCreateProps) {

  const { formRef, processing, handleCreate } = useClaimCreate()

  const lang = useLangStore((l) => l.lang)

  const DATA = CLAIM_FORM_CONSTANTS[lang]

  const routes: Route[] = [
    { label: DATA.routes.claim, url: route("claims.create") },
  ]

  return (
    <BlogLayout routes={routes}>
      <Head title={DATA.head} />
      <ClaimForm
        ref={formRef}
        DATA={DATA}
        posts={posts}
        post={post}
        works={works}
        work={work}
        site={site}
        media={media}
        claimant={claimant}
        limits={limits}
        onSubmit={handleCreate}
        processing={processing}
      />
    </BlogLayout>
  )
}

export default ClaimCreate
