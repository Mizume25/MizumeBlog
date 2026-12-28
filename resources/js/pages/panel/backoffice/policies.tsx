/**
 * panel/backoffice/policies: políticas de la web (posts policies), con su estado y sus idiomas.
 * Crear: policies/create. Editar: panel.posts.edit. Las borradas pasan a la papelera, al final.
 */

import { Head } from "@inertiajs/react"
import { Eye, RotateCcw } from "lucide-react"
import { useState } from "react"
import LocaleBadges from "@/components/locale-badges"
import { DATA_BACKOFFICE, DATA_BACKOFFICE_POLICIES } from "@/constants/backoffice-constants"
import { CreateLink, DeleteButton, LinkCard, ListSection } from "@/core/desktop/backoffice-components"
import { AUDIENCE_CSS } from "@/core/desktop/policies-index-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { useLangStore } from "@/store/lang-store"
import { confirmDelete } from "@/types"
import { BackofficePoliciesProps, BackofficePolicy } from "@/types/custom/backoffice-types"
import { handleRequest } from "@/types/request"

const STATUS_CSS: Record<BackofficePolicy["status"], string> = {
    published: "bg-btn-success text-btn-success-foreground",
    scheduled: "bg-btn-info text-btn-info-foreground",
    draft: "bg-btn-warning text-btn-warning-foreground",
}

function BackofficePolicies({ policies, trash }: BackofficePoliciesProps) {

    const lang = useLangStore((l) => l.lang)

    const TEXT = DATA_BACKOFFICE_POLICIES[lang]

    const [processing, setProcessing] = useState(false)

    const options = {
        preserveScroll: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
    }

    const onDelete = (id: number) => confirmDelete(TEXT.delete.title, TEXT.delete.text, () =>
        handleRequest("destroy", route("panel.posts.destroy", id), {}, options))

    const onRestore = (id: number) => handleRequest("update", route("panel.posts.restore", id), {}, options)

    return (
        <>
            <Head title={DATA_BACKOFFICE[lang].heads.policies} />
            <WorkShopMain>
                <ListSection
                    title={TEXT.title}
                    subtitle={TEXT.subtitle}
                    empty={TEXT.empty}
                    action={<CreateLink href={route("panel.backoffice.policies.create")} label={TEXT.create} />}
                >
                    {policies.map((post) => (
                        <LinkCard
                            key={post.id}
                            href={route("panel.posts.edit", post.id)}
                            label={`${TEXT.edit}: ${post.title}`}
                            actions={
                                <>
                                    {post.url && (
                                        <a
                                            href={post.url}
                                            aria-label={`${TEXT.view}: ${post.title}`}
                                            title={TEXT.view}
                                            className="flex w-11 shrink-0 items-center justify-center rounded-xl border border-border bg-btn-info text-btn-info-foreground transition-colors hover:bg-btn-info-foreground hover:text-btn-info focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                                        >
                                            <Eye className="size-icon" aria-hidden />
                                        </a>
                                    )}
                                    <DeleteButton label={`${TEXT.delete.label}: ${post.title}`} disabled={processing} onClick={() => onDelete(post.id)} />
                                </>
                            }
                        >
                            <p className="font-semibold break-words">{post.title}</p>
                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                <span className={`rounded-full px-2 py-0.5 text-micro font-bold ${STATUS_CSS[post.status]}`}>
                                    {TEXT.status[post.status]}{post.status === "scheduled" && ` · ${post.publish_date}`}
                                </span>
                                <span className={`rounded-full px-2 py-0.5 text-micro font-bold ${AUDIENCE_CSS[post.audience]}`}>{TEXT.audience[post.audience]}</span>
                                <LocaleBadges locales={post.locales} lang={lang} />
                            </div>
                            <p className="mt-2 line-clamp-2 text-sm font-light opacity-80">{post.description || TEXT.noDescription}</p>
                            {post.updated_at && <p className="mt-2 text-micro italic opacity-85">{TEXT.updated}: {post.updated_at}</p>}
                        </LinkCard>
                    ))}
                </ListSection>

                {trash.length > 0 && (
                    <ListSection title={TEXT.trash.title} subtitle={TEXT.trash.subtitle} empty="">
                        {trash.map((post) => (
                            <li key={post.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-mizume-primary p-4 text-mizume-primary-foreground">
                                <div className="min-w-0">
                                    <p className="font-semibold break-words">{post.title}</p>
                                    <p className="text-micro italic opacity-85">{TEXT.trash.deleted}: {post.deleted_at}</p>
                                </div>
                                <button
                                    type="button"
                                    disabled={processing}
                                    onClick={() => onRestore(post.id)}
                                    aria-label={`${TEXT.trash.restore}: ${post.title}`}
                                    className="min-h-control-lg rounded-md flex cursor-pointer items-center gap-2 bg-btn-success px-4 font-bold text-btn-success-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                                >
                                    <RotateCcw className="size-icon" aria-hidden /> {TEXT.trash.restore}
                                </button>
                            </li>
                        ))}
                    </ListSection>
                )}
            </WorkShopMain>
        </>
    )
}

BackofficePolicies.layout = BackofficeLayout

export default BackofficePolicies
