/**
 * panel/backoffice/accessibility: dos listas planas, cada recuadro entero es un enlace a su formulario.
 * - Contenido legal: posts legality → PostForm (sin selector de tema).
 * - Términos y condiciones de uso: consent_terms → ConsentTermForm.
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { Head, Link } from "@inertiajs/react"
import { Pencil, Plus, Trash2 } from "lucide-react"
import { ReactNode, useState } from "react"
import { confirmDelete } from "@/types"
import { handleRequest } from "@/types/request"
import { DATA_BACKOFFICE, DATA_LEGALITIES } from "@/constants/backoffice-constants"
import { CONSENT_TERM_CONSTANTS } from "@/constants/consent-term-constants"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { useLangStore } from "@/store/lang-store"
import { BackofficeAccessibilityProps } from "@/types/custom/backoffice-types"

const BADGE = "text-[11px] font-bold px-2 py-0.5 rounded-full border whitespace-nowrap"

interface ListSectionProps {
    title: string,
    subtitle: string,
    empty: string,
    /** Acción a la derecha del título (p. ej. crear) */
    action?: ReactNode,
    children: ReactNode[],
}

/** Bloque de listado: cabecera + lista (o mensaje si está vacía) */
const ListSection = ({ title, subtitle, empty, action, children }: ListSectionProps) => (
    <section className="col-span-full w-full flex flex-col gap-4 bg-mizume-secondary p-5 rounded-2xl">
        <header className="flex flex-row flex-wrap items-start justify-between gap-3">
            <div>
                <h2 className="text-lg font-bold text-mizume-secondary-foreground">{title}</h2>
                <p className="text-xs italic text-mizume-secondary-foreground/80">{subtitle}</p>
            </div>
            {action}
        </header>

        {children.length === 0 ? (
            <BlocTurtleMessage status="dead" text={empty} className="text-mizume-secondary-foreground" />
        ) : (
            <ul className="flex flex-col gap-3">{children}</ul>
        )}
    </section>
)

interface LinkCardProps {
    href: string,
    label: string,
    /** Acciones junto al recuadro (fuera del enlace: un botón no puede ir dentro de un <a>) */
    actions?: ReactNode,
    children: ReactNode,
}

/** Recuadro entero enlazado al formulario de edición */
const LinkCard = ({ href, label, actions, children }: LinkCardProps) => (
    <li className="flex items-stretch gap-2">
        <Link
            href={href}
            aria-label={label}
            className="group flex min-w-0 flex-1 items-center gap-4 rounded-xl border border-border bg-mizume-primary p-4 text-mizume-primary-foreground transition-all hover:-translate-y-0.5 hover:shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
        >
            <div className="min-w-0 flex-1">{children}</div>
            <span
                aria-hidden="true"
                className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-mizume-fourthary text-mizume-tertiary transition-transform group-hover:scale-105"
            >
                <Pencil size={16} />
            </span>
        </Link>
        {actions}
    </li>
)

interface DeleteButtonProps {
    label: string,
    disabled?: boolean,
    onClick: () => void,
}

/** Papelera roja junto al recuadro (mismo estilo que las acciones de las tablas) */
const DeleteButton = ({ label, disabled, onClick }: DeleteButtonProps) => (
    <button
        type="button"
        onClick={onClick}
        disabled={disabled}
        aria-label={label}
        title={label}
        className="flex w-11 shrink-0 items-center justify-center rounded-xl border border-border bg-btn-danger text-btn-danger-foreground transition-colors cursor-pointer hover:bg-btn-danger-foreground hover:text-btn-danger focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
    >
        <Trash2 size={16} />
    </button>
)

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
                        <Link
                            href={route("panel.backoffice.consent-terms.create")}
                            className="flex items-center gap-2 rounded-full border-2 border-black bg-mizume-tertiary px-4 py-1.5 text-sm font-bold text-mizume-tertiary-foreground shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] transition-transform hover:-translate-y-0.5"
                        >
                            <Plus className="size-4" /> {TEXT.terms.create}
                        </Link>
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
