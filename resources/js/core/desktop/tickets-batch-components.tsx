/**
 * @fileoverview Importación por CSV en el backoffice (panel/backoffice/tickets/batch): un solo ticket
 * con una obra por fila. Se acepta entera o se abre cada obra en su ficha (tickets/show).
 */

import { DATA_TICKETS_TYPE } from "@/constants/tickets-constants"
import { MUTED, Section } from "@/core/desktop/claims-show-components"
import { TicketActions, TicketChange, TicketEntity, TicketStatusBadge } from "@/core/desktop/tickets-index-components"
import useTicketResolve from "@/hooks/custom/forms/use-ticket-resolve"
import { BackofficeTicketBatchProps } from "@/types/custom/tickets-types"
import { Check } from "lucide-react"

type BatchCardProps = Pick<BackofficeTicketBatchProps, "batch"> & { DATA: DATA_TICKETS_TYPE }

/** Quién importó, cuándo, cuánto y aceptar todo de una vez */
export const TicketBatchSummaryCard = ({ batch, DATA }: BatchCardProps) => {
    const TEXT = DATA.batch
    const { processing, approveBatch } = useTicketResolve()
    const pending = batch.pending > 0

    return (
        <Section title={TEXT.title} className="md:col-span-2">
            <p className="text-xl font-bold">{TEXT.counts(batch.works, batch.authors, batch.tags)}</p>
            <div className="flex flex-wrap items-center gap-2">
                <TicketStatusBadge status={pending ? "pending" : "approved"} DATA={DATA} />
                {pending && batch.pending < batch.works && <span className="text-sm font-semibold">{TEXT.pending(batch.pending)}</span>}
            </div>

            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                <dt className="font-semibold">{DATA.show.by}</dt>
                <dd className="break-all">
                    {batch.user
                        ? <>{batch.user.name} · <a href={`mailto:${batch.user.email}`} className="underline underline-offset-2">{batch.user.email}</a></>
                        : DATA.noUser}
                </dd>
                <dt className="font-semibold">{DATA.show.date}</dt>
                <dd>{batch.created_at}</dd>
            </dl>

            <p className={MUTED}>{pending ? TEXT.hint : TEXT.resolved}</p>
            {pending && (
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => approveBatch(batch.id)}
                    className="min-h-control-lg rounded-md flex w-full cursor-pointer items-center justify-center gap-2 bg-btn-success px-4 font-bold text-btn-success-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50 sm:w-fit"
                >
                    <Check aria-hidden className="size-icon-lg" />{TEXT.accept}
                </button>
            )}
        </Section>
    )
}

type BatchWorksProps = Pick<BackofficeTicketBatchProps, "tickets"> & { DATA: DATA_TICKETS_TYPE }

/** El de la tarjeta (CARD): las filas de la tabla de tickets van sobre otro fondo */
const CARD_TEXT = "text-mizume-secondary-foreground"

/** Una fila por obra: su ticket se puede abrir o aceptar suelto */
export const TicketBatchWorksCard = ({ tickets, DATA }: BatchWorksProps) => {
    const { processing, approve, approveBatch } = useTicketResolve()

    return (
        <Section title={DATA.batch.works} className="md:col-span-2">
            <ul className="flex flex-col divide-y divide-border/50">
                {tickets.map((ticket) => (
                    <li key={ticket.id} className="flex items-center gap-3 py-3">
                        <div className="flex min-w-0 flex-1 flex-col gap-1.5 sm:flex-row sm:items-center sm:gap-6">
                            <TicketEntity ticket={ticket} DATA={DATA} textClass={CARD_TEXT} />
                            <TicketChange ticket={ticket} DATA={DATA} textClass={CARD_TEXT} />
                            <span><TicketStatusBadge status={ticket.status} DATA={DATA} /></span>
                        </div>
                        <TicketActions ticket={ticket} DATA={DATA} processing={processing} onApprove={approve} onApproveBatch={approveBatch} />
                    </li>
                ))}
            </ul>
        </Section>
    )
}
