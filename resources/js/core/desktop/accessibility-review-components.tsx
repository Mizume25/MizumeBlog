/**
 * @fileoverview Aviso diario de accesibilidad multilenguaje en panel/backoffice/accessibility:
 * el pendiente con su lista de fichas (cada una enlaza a su formulario) y los anteriores, ya cerrados.
 */

import { CheckCircle2, Languages, Pencil, ScanSearch } from "lucide-react"
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { ACCESSIBILITY_REVIEW_TYPE } from "@/constants/accessibility-review-constants"
import { AccessibilityItem, AccessibilityReviewRecord } from "@/types/custom/backoffice-types"

const BADGE = "text-micro font-bold px-2 py-0.5 rounded-full border whitespace-nowrap"

interface AccessibilityReviewsProps {
    reviews: AccessibilityReviewRecord[],
    TEXT: ACCESSIBILITY_REVIEW_TYPE,
    processing: boolean,
    onResolve: (id: number) => void,
    /** Revisar ahora: crea o actualiza el aviso de hoy */
    onAudit: () => void,
}

export const AccessibilityReviews = ({ reviews, TEXT, processing, onResolve, onAudit }: AccessibilityReviewsProps) => {
    const current = reviews.find((review) => review.status === "pending")
    const previous = reviews.filter((review) => review !== current)

    return (
        <section className="col-span-full w-full flex flex-col gap-4 bg-mizume-secondary p-5 rounded-2xl text-mizume-secondary-foreground">
            <header className="flex flex-row flex-wrap items-start justify-between gap-3">
                <div className="max-w-3xl">
                    <h2 className="flex items-center gap-2 text-title-block font-bold">
                        <Languages aria-hidden className="size-icon-lg" />
                        {TEXT.title}
                    </h2>
                    <p className="text-xs italic opacity-80">{TEXT.subtitle}</p>
                </div>
                <button
                    type="button"
                    onClick={onAudit}
                    disabled={processing}
                    className="min-h-control-sm rounded-md flex items-center gap-2 border-2 border-black bg-mizume-tertiary px-4 text-sm font-bold text-mizume-tertiary-foreground shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] transition-transform enabled:cursor-pointer enabled:hover:-translate-y-0.5 disabled:cursor-wait disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                >
                    <ScanSearch aria-hidden className="size-icon" />
                    {processing ? TEXT.auditing : TEXT.audit}
                </button>
            </header>

            {current ? (
                <AccessibilityCurrent review={current} TEXT={TEXT} processing={processing} onResolve={onResolve} />
            ) : (
                <BlocTurtleMessage status="smile" text={TEXT.empty} className="text-mizume-secondary-foreground" />
            )}

            {previous.length > 0 && (
                <div className="flex flex-col gap-2">
                    <h3 className="text-sm font-bold uppercase tracking-wide opacity-80">{TEXT.previous}</h3>
                    <ul className="flex flex-col gap-1">
                        {previous.map((review) => (
                            <li key={review.id} className="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg bg-mizume-primary/90 px-3 py-2 text-sm text-mizume-primary-foreground">
                                <span className="font-semibold">{review.name}</span>
                                <span className="opacity-85">{TEXT.count(review.total)}</span>
                                <span className="text-micro italic opacity-85">
                                    {TEXT.closedBy(review.resolved_by)}{review.resolved_at ? ` · ${review.resolved_at}` : ""}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </section>
    )
}

interface AccessibilityCurrentProps {
    review: AccessibilityReviewRecord,
    TEXT: ACCESSIBILITY_REVIEW_TYPE,
    processing: boolean,
    onResolve: (id: number) => void,
}

const AccessibilityCurrent = ({ review, TEXT, processing, onResolve }: AccessibilityCurrentProps) => (
    <div className="flex flex-col gap-3">
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-mizume-primary p-4 text-mizume-primary-foreground">
            <div className="flex flex-col gap-1">
                <p className="font-bold">{review.name}</p>
                <div className="flex flex-wrap items-center gap-2">
                    <span className={`${BADGE} text-btn-warning-foreground bg-btn-warning border-btn-warning`}>{TEXT.pending}</span>
                    <span className="text-sm opacity-85">{TEXT.count(review.total)}</span>
                </div>
            </div>
            <button
                type="button"
                disabled={processing}
                onClick={() => onResolve(review.id)}
                className="min-h-control rounded-md flex items-center gap-2 bg-btn-success px-3 text-sm font-semibold text-btn-success-foreground transition-colors hover-tint disabled:opacity-50 cursor-pointer disabled:cursor-not-allowed"
            >
                <CheckCircle2 aria-hidden className="size-icon" />
                {TEXT.resolve}
            </button>
        </div>

        <ul className="flex flex-col gap-2">
            {review.items.map((item) => (
                <AccessibilityItemRow key={`${item.type}-${item.id}`} item={item} TEXT={TEXT} />
            ))}
        </ul>
    </div>
)

const AccessibilityItemRow = ({ item, TEXT }: { item: AccessibilityItem, TEXT: ACCESSIBILITY_REVIEW_TYPE }) => {
    const body = (
        <>
            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-2">
                    <span className={`${BADGE} text-btn-info-foreground bg-btn-info border-btn-info`}>{TEXT.types[item.type]}</span>
                    <span className="truncate font-semibold">{item.name}</span>
                </div>
                <ul className="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm opacity-90">
                    {Object.entries(item.missing).map(([field, locales]) => (
                        <li key={field}>
                            <span className="font-semibold">{TEXT.fields[field] ?? field}</span>
                            {": "}{TEXT.missingIn} {locales.map((locale) => TEXT.locales[locale] ?? locale).join(", ")}
                        </li>
                    ))}
                </ul>
            </div>
            {item.edit_url && (
                <span aria-hidden="true" className="hidden sm:flex size-9 shrink-0 items-center justify-center rounded-lg bg-mizume-fourthary text-mizume-tertiary transition-transform group-hover:scale-105">
                    <Pencil className="size-icon" />
                </span>
            )}
        </>
    )

    const CARD = "group flex items-center gap-4 rounded-xl border border-border bg-mizume-primary p-3 text-mizume-primary-foreground"

    return (
        <li>
            {/* En otra pestaña: la lista del aviso sigue a mano mientras se corrigen las fichas */}
            {item.edit_url ? (
                <a
                    href={item.edit_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label={`${TEXT.open}: ${item.name}`}
                    className={`${CARD} transition-all hover:-translate-y-0.5 hover:shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus`}
                >
                    {body}
                </a>
            ) : (
                <div className={CARD}>{body}</div>
            )}
        </li>
    )
}
