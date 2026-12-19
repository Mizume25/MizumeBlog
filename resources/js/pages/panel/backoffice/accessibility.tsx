/**
 * panel/backoffice/accessibility: dos listas planas, cada recuadro entero es un enlace a su formulario.
 * - Contenido legal: posts legality → PostForm (sin selector de tema).
 * - Términos y condiciones de uso: consent_terms → ConsentTermForm.
 */

import { Head } from "@inertiajs/react"
import { useState } from "react"
import { confirmDelete } from "@/types"
import { handleRequest } from "@/types/request"
import { DATA_BACKOFFICE, DATA_LEGALITIES } from "@/constants/backoffice-constants"
import { CONSENT_TERM_CONSTANTS } from "@/constants/consent-term-constants"
import { CreateLink, DeleteButton, LinkCard, ListSection } from "@/core/desktop/backoffice-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { useLangStore } from "@/store/lang-store"
import { BackofficeAccessibilityProps } from "@/types/custom/backoffice-types"

const BADGE = "text-[11px] font-bold px-2 py-0.5 rounded-full border whitespace-nowrap"

function BackofficeAccessibility({ legalities, termsList }: BackofficeAccessibilityProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_BACKOFFICE[lang]

    const TEXT = DATA_LEGALITIES[lang]

    const TERM = CONSENT_TERM_CONSTANTS[lang]

    const CONTEXTS = TERM.CONTEXT_LABELS

    // Borrado desde la lista: confirma y, al volver (redirect a esta página), sale el mensaje del servidor
    const [deleting, setDeleting] = useState(false)

    const onDeleteTerm = (id: number) => {
        if (deleting) return

        confirmDelete(TERM.delete.title, TERM.delete.text, () =>
            handleRequest('destroy', route("panel.backoffice.consent-terms.destroy", id), {}, {
                preserveScroll: true,
                onStart: () => setDeleting(true),
                onFinish: () => setDeleting(false),
            })
        )
    }

    return (
        <>
            <Head title={DATA.heads.accessibility} />
            <WorkShopMain>
                {/* Contenido legal (posts legality) */}
                <ListSection title={TEXT.title} subtitle={TEXT.subtitle} empty={TEXT.empty}>
                    {legalities.map((post) => (
                        <LinkCard key={post.id} href={route("panel.posts.edit", post.id)} label={`${TEXT.edit}: ${post.title}`}>
                            <p className="truncate font-semibold">{post.title}</p>
                            <p className="mt-1 line-clamp-2 text-sm font-light opacity-80">
                                {post.description || TEXT.noDescription}
                            </p>
                            {post.updated_at && (
                                <p className="mt-2 text-[11px] italic opacity-85">{TEXT.updated}: {post.updated_at}</p>
                            )}
                        </LinkCard>
                    ))}
                </ListSection>

                {/* Términos y condiciones de uso (consent_terms) */}
                <ListSection
                    title={TEXT.terms.title}
                    subtitle={TEXT.terms.subtitle}
                    empty={TEXT.terms.empty}
                    action={
                        <CreateLink href={route("panel.backoffice.consent-terms.create")} label={TEXT.terms.create} />
                    }
                >
                    {termsList.map((term) => (
                        <LinkCard
                            key={term.id}
                            href={route("panel.backoffice.consent-terms.edit", term.id)}
                            label={`${TEXT.edit}: ${term.body.slice(0, 60)}`}
                            actions={
                                <DeleteButton
                                    label={`${TERM.delete.label}: ${term.body.slice(0, 60)}`}
                                    disabled={deleting}
                                    onClick={() => onDeleteTerm(term.id)}
                                />
                            }
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                <span className={`${BADGE} text-btn-info-foreground bg-btn-info border-btn-info`}>
                                    {CONTEXTS[term.context]}
                                </span>
                                <span className={`${BADGE} ${term.active
                                    ? 'text-btn-success-foreground bg-btn-success border-btn-success'
                                    : 'text-btn-danger-foreground bg-btn-danger border-btn-danger'}`}
                                >
                                    {term.active ? TEXT.terms.active : TEXT.terms.inactive}
                                </span>
                                <span className="text-[11px] italic opacity-85">{TEXT.terms.position}: {term.position}</span>
                            </div>
                            <p className={`mt-2 line-clamp-2 text-sm font-light ${term.active ? 'opacity-100' : 'opacity-85'}`}>
                                {term.body}
                            </p>
                            {term.updated_at && (
                                <p className="mt-2 text-[11px] italic opacity-85">{TEXT.updated}: {term.updated_at}</p>
                            )}
                        </LinkCard>
                    ))}
                </ListSection>
            </WorkShopMain>
        </>
    )
}

BackofficeAccessibility.layout = BackofficeLayout

export default BackofficeAccessibility
