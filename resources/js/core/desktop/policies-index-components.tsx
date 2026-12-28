/**
 * @fileoverview Componentes de policies/index: rejilla y tarjeta de política
 */

import { DATA_POLICIES_INDEX_TYPE } from "@/constants/policies-index-constants";
import { formatDate } from "@/lib/utils";
import { PolicyListItem } from "@/types/custom/policies-index-types";
import { PolicyAudience } from "@/types/definitions";
import { Link } from "@inertiajs/react";
import { BookOpen, CalendarDays, ScrollText, UserRound } from "lucide-react";
import { ReactNode } from "react";

/** Mismo contenedor que AuthorsMain */
export const PoliciesMain = ({ children }: { children: ReactNode }) => {
    return (
        <div className="mx-auto grid w-full max-w-page grid-cols-1 gap-8 rounded-2xl bg-mizume-primary p-panel md:grid-cols-2 xl:grid-cols-3">
            {children}
        </div>
    )
}

interface PolicyCardProps {
    policy: PolicyListItem
    labels: DATA_POLICIES_INDEX_TYPE["card"]
    /** Etiqueta «Para usuarios / Para editores» (solo para quien ve las dos) */
    showAudience: boolean
}

export const AUDIENCE_CSS: Record<PolicyAudience, string> = {
    users: "bg-btn-info text-btn-info-foreground",
    editors: "bg-btn-warning text-btn-warning-foreground",
}

const ACTION = "min-h-control rounded-md flex flex-1 items-center justify-center gap-2 px-4 text-sm font-bold transition-colors hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/** Tarjeta de política: mismo estilo que AuthorCard. Solo se listan políticas con code */
export const PolicyCard = ({ policy, labels, showAudience }: PolicyCardProps) => {
    return (
        <article className="w-full h-full bg-card text-card-foreground rounded-2xl border-2 border-transparent flex flex-col gap-4 p-6 transition duration-300 ease-out motion-safe:hover:-translate-y-1 hover:border-mizume-tertiary hover:shadow-xl motion-safe:focus-within:-translate-y-1 focus-within:border-mizume-tertiary focus-within:shadow-xl motion-reduce:transition-none">
            <header className="flex items-start gap-3">
                <span className="shrink-0 rounded-full bg-card-muted p-3 text-card-muted-foreground">
                    <ScrollText aria-hidden className="size-6" />
                </span>
                <div className="min-w-0">
                    <h3 className="break-words text-title-block font-extrabold leading-tight">{policy.title}</h3>
                    {showAudience && (
                        <span className={`mt-2 inline-block rounded-full px-2 py-0.5 text-micro font-bold ${AUDIENCE_CSS[policy.audience]}`}>
                            {labels.audience[policy.audience]}
                        </span>
                    )}
                </div>
            </header>

            <p className="text-sm leading-relaxed bg-card-muted text-card-muted-foreground rounded-lg p-3">
                {policy.description || labels.noDescription}
            </p>

            <dl className="grid grid-cols-[auto_1fr] items-center gap-x-3 gap-y-2 text-sm">
                {policy.publish_date && (
                    <>
                        <dt className="flex items-center gap-1 font-semibold">
                            <CalendarDays aria-hidden className="size-icon shrink-0" />
                            {labels.published}
                        </dt>
                        <dd>{formatDate(policy.publish_date)}</dd>
                    </>
                )}
                {policy.user && (
                    <>
                        <dt className="flex items-center gap-1 font-semibold">
                            <UserRound aria-hidden className="size-icon shrink-0" />
                            {labels.by}
                        </dt>
                        <dd className="break-words">{policy.user.name}</dd>
                    </>
                )}
            </dl>

            {/* Enlace real: se puede abrir en otra pestaña. El aria-label distingue cada tarjeta */}
            <div className="mt-auto w-full flex gap-2 border-t border-current/15 pt-4">
                {policy.code && (
                    <Link
                        href={route("policies.show", policy.code)}
                        aria-label={`${labels.read} ${policy.title}`}
                        className={`${ACTION} bg-btn-info text-btn-info-foreground`}
                    >
                        <BookOpen aria-hidden className="size-icon shrink-0" />
                        {labels.read}
                    </Link>
                )}
            </div>
        </article>
    )
}
