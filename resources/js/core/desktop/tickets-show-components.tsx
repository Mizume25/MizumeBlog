/**
 * @fileoverview Ficha de un ticket del backoffice (panel/backoffice/tickets/show): qué ha cambiado y su resolución
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { DATA_TICKETS_TYPE, fieldLabel } from "@/constants/tickets-constants"
import { WORK_FORM_CONSTANT } from "@/constants/work-form-constants"
import { MUTED, Section } from "@/core/desktop/claims-show-components"
import { TicketBadge, TicketStatusBadge } from "@/core/desktop/tickets-index-components"
import useTicketResolve from "@/hooks/custom/forms/use-ticket-resolve"
import { Lang } from "@/store/lang-store"
import { RecentTicket, TicketRecord, TicketValue } from "@/types/custom/tickets-types"
import { Link } from "@inertiajs/react"
import { Check, Pencil, TriangleAlert, Undo2 } from "lucide-react"

interface TicketCardProps {
    ticket: TicketRecord,
    DATA: DATA_TICKETS_TYPE,
}

/** Qué ficha, quién, cuándo, sus alertas y la imagen que tiene ahora */
export const TicketSummaryCard = ({ ticket, DATA }: TicketCardProps) => {
    const TEXT = DATA.show
    const flags = ticket.flags
    const names = (fields: string[]) => fields.map((field) => fieldLabel(field, DATA)).join(", ")

    return (
        <Section title={`${TEXT.summary} #${ticket.id}`}>
            <p className="break-words text-xl font-bold">{ticket.name ?? DATA.noName}</p>
            <div className="flex flex-wrap items-center gap-2">
                <TicketBadge>{DATA.TYPE_LABELS[ticket.type]}</TicketBadge>
                <TicketBadge>{DATA.ACTION_LABELS[ticket.action]}</TicketBadge>
                <TicketStatusBadge status={ticket.status} DATA={DATA} />
            </div>
            {ticket.deleted && <p className={MUTED}>{TEXT.deleted}</p>}
            {ticket.imported_from && <p className="text-sm font-semibold">{TEXT.imported(ticket.imported_from)}</p>}

            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                <dt className="font-semibold">{TEXT.by}</dt>
                <dd className="break-all">
                    {ticket.user
                        ? <>{ticket.user.name} · <a href={`mailto:${ticket.user.email}`} className="underline underline-offset-2">{ticket.user.email}</a></>
                        : DATA.noUser}
                </dd>
                <dt className="font-semibold">{TEXT.source}</dt>
                <dd>{DATA.SOURCE_LABELS[ticket.source]}</dd>
                <dt className="font-semibold">{TEXT.date}</dt>
                <dd>{ticket.created_at}</dd>
                {ticket.reviewed_at && <>
                    <dt className="font-semibold">{TEXT.reviewed}</dt>
                    <dd>{ticket.reviewer?.name ?? DATA.noUser} · {ticket.reviewed_at}</dd>
                </>}
            </dl>

            {flags && (
                <div className="flex flex-col gap-1 rounded-xl border border-btn-warning/60 bg-black/30 p-3 text-sm text-white">
                    <h3 className="flex items-center gap-2 font-bold"><TriangleAlert aria-hidden className="size-4 text-btn-warning" />{TEXT.alerts}</h3>
                    <ul className="list-disc pl-5">
                        {flags.field_cleared && <li>{TEXT.flags.field_cleared}: {names(flags.field_cleared.fields ?? [])}</li>}
                        {flags.text_reduction && <li>{TEXT.flags.text_reduction}: {names(flags.text_reduction.fields ?? [])}</li>}
                        {flags.burst && <li>{TEXT.flags.burst(flags.burst.count, flags.burst.minutes)}</li>}
                    </ul>
                </div>
            )}

            {ticket.image_url && (
                <figure className="flex flex-col gap-1">
                    <figcaption className="text-sm font-semibold">{TEXT.currentImage}</figcaption>
                    <img src={ticket.image_url} alt={ticket.name ?? ""} className="max-h-64 w-fit max-w-full rounded-xl object-contain" />
                </figure>
            )}
        </Section>
    )
}

interface TicketValueTextProps {
    field: string,
    value: TicketValue,
    DATA: DATA_TICKETS_TYPE,
    lang: Lang,
}

const TicketValueText = ({ field, value, DATA, lang }: TicketValueTextProps) => {
    if (value === null || value.length === 0) return <span className={MUTED}>{DATA.show.empty}</span>
    if (Array.isArray(value)) return <>{value.join(", ")}</>

    // Enums: el diff guarda el valor de la base de datos
    const FORM = WORK_FORM_CONSTANT[lang]
    const options: Record<string, string> | null =
        field === "medium" ? FORM.select_medium.options : field === "category" ? FORM.select.options : null

    return <>{options?.[value] ?? value}</>
}

/** Con scroll propio: la biografía de un autor puede ser muy larga */
const VALUE = "max-h-96 overflow-y-auto whitespace-pre-line break-words"

/** Antes / ahora, campo a campo */
export const TicketChangesCard = ({ ticket, DATA, lang }: TicketCardProps & { lang: Lang }) => {
    const TEXT = DATA.show

    return (
        <Section title={TEXT.changes}>
            {ticket.changes.length === 0 && <BlocTurtleMessage status="dead" text={TEXT.noChanges} className="p-2" imageClassName="h-20 w-20" />}
            <ul className="flex flex-col gap-3">
                {ticket.changes.map((change) => (
                    <li key={change.field} className="flex flex-col gap-2 rounded-xl bg-black/15 p-3">
                        <h3 className="font-bold">{fieldLabel(change.field, DATA)}</h3>
                        <dl className="grid grid-cols-1 gap-2 text-sm lg:grid-cols-2 *:min-w-0">
                            <div className="rounded-lg border-l-4 border-btn-danger bg-black/15 p-2">
                                <dt className="text-xs font-semibold uppercase opacity-80">{TEXT.before}</dt>
                                <dd className={VALUE}><TicketValueText field={change.field} value={change.old} DATA={DATA} lang={lang} /></dd>
                            </div>
                            <div className="rounded-lg border-l-4 border-btn-success bg-black/15 p-2">
                                <dt className="text-xs font-semibold uppercase opacity-80">{TEXT.after}</dt>
                                <dd className={VALUE}><TicketValueText field={change.field} value={change.new} DATA={DATA} lang={lang} /></dd>
                            </div>
                        </dl>
                    </li>
                ))}
            </ul>
        </Section>
    )
}

const ACTION = "flex min-h-12 flex-1 cursor-pointer items-center justify-center gap-2 rounded-2xl px-4 font-bold hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50"

/** Aceptar · Corregir (formulario de la ficha) · Restaurar (solo borrados, también si ya se aceptó) */
export const TicketResolutionCard = ({ ticket, others, DATA }: TicketCardProps & { others: number }) => {
    const TEXT = DATA.show
    const { processing, approve, restore } = useTicketResolve()
    const pending = ticket.status === "pending"

    return (
        <Section title={TEXT.resolution} className="md:col-span-2">
            <p className={MUTED}>{pending ? TEXT.hint : TEXT.resolved}</p>
            {pending && others > 0 && <p className="text-sm font-semibold">{TEXT.others(others)}</p>}

            <div className="flex flex-col gap-3 sm:flex-row">
                {pending && (
                    <button type="button" disabled={processing} onClick={() => approve(ticket.id)} className={`${ACTION} bg-btn-success text-btn-success-foreground`}>
                        <Check aria-hidden className="size-5" />{DATA.accept}
                    </button>
                )}
                {/* En otra pestaña: se corrige la ficha sin perder el ticket */}
                {ticket.edit_url && (
                    <a href={ticket.edit_url} target="_blank" rel="noopener noreferrer" className={`${ACTION} bg-mizume-tertiary text-mizume-tertiary-foreground`}>
                        <Pencil aria-hidden className="size-5" />{TEXT.fix}
                        <span className="sr-only"> {TEXT.newTab}</span>
                    </a>
                )}
                {ticket.restorable && (
                    <button
                        type="button"
                        disabled={processing}
                        onClick={() => restore(ticket.id, { ...TEXT.confirmRestore, ok: TEXT.restore, cancel: TEXT.cancel })}
                        className={`${ACTION} bg-btn-info text-btn-info-foreground`}
                    >
                        <Undo2 aria-hidden className="size-5" />{TEXT.restore}
                    </button>
                )}
            </div>
        </Section>
    )
}

/** Últimos tickets de la misma persona que aún no se han borrado */
export const TicketRecentCard = ({ recent, DATA }: { recent: RecentTicket[], DATA: DATA_TICKETS_TYPE }) => (
    <Section title={DATA.show.recent} className="md:col-span-2">
        {recent.length === 0 && <BlocTurtleMessage status="dead" text={DATA.show.noRecent} className="p-2" imageClassName="h-20 w-20" />}
        <ul className="flex flex-col gap-2">
            {recent.map((ticket) => (
                <li key={ticket.id} className="flex flex-wrap items-center gap-2 text-sm">
                    <TicketStatusBadge status={ticket.status} DATA={DATA} />
                    <Link href={route("panel.backoffice.tickets.show", ticket.id)} className="min-w-0 break-words font-semibold underline underline-offset-2">
                        {ticket.name ?? DATA.noName}
                    </Link>
                    <span className="opacity-80">{DATA.TYPE_LABELS[ticket.type]} · {DATA.ACTION_LABELS[ticket.action]} · {ticket.created_at}</span>
                </li>
            ))}
        </ul>
    </Section>
)
