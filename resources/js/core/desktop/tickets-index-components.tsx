/**
 * @fileoverview Lista de tickets del backoffice (panel/backoffice/tickets).
 * Misma estructura que la de reportes: filtros, tabla en tablet/desktop y tarjetas en mobile.
 */

import AppCheckbox from "@/components/app-checkbox"
import AppSelect from "@/components/app-select"
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { BlocSelectTabs, BlocTabs } from "@/blocs/bloc-manage-info"
import { Button } from "@/components/animate-ui/components/buttons/button"
import { DATA_TICKETS_TYPE, fieldLabel, TICKET_ACTIONS, TICKET_SOURCES, TICKET_TABS, TICKET_TYPES } from "@/constants/tickets-constants"
import { FilterSearch } from "@/core/desktop/utils-components"
import useTicketResolve from "@/hooks/custom/forms/use-ticket-resolve"
import type useTicketsIndex from "@/hooks/custom/use-tickets-index"
import { TicketListItem } from "@/types/custom/tickets-types"
import { RevisionStatus } from "@/types/definitions"
import { Link } from "@inertiajs/react"
import { Check, Eye, Filter, RotateCcwIcon, TriangleAlert } from "lucide-react"
import { ReactNode } from "react"

const badge = "text-[11px] font-bold px-2 py-1 rounded-full border whitespace-nowrap"

const STATUS_CSS: Record<RevisionStatus, string> = {
    pending: "text-btn-warning-foreground bg-btn-warning border-btn-warning",
    approved: "text-btn-success-foreground bg-btn-success border-btn-success",
    rejected: "text-btn-danger-foreground bg-btn-danger border-btn-danger",
}

export const TicketStatusBadge = ({ status, DATA }: { status: RevisionStatus, DATA: DATA_TICKETS_TYPE }) => (
    <span className={`${badge} ${STATUS_CSS[status]}`}>{DATA.STATUS_LABELS[status]}</span>
)

export const TicketBadge = ({ children }: { children: ReactNode }) => (
    <span className={`${badge} w-fit text-accent-foreground bg-accent border-accent`}>{children}</span>
)

const ICON_BTN = "size-9 md:size-8 shrink-0 flex items-center justify-center border border-border rounded transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

interface TicketRowProps {
    ticket: TicketListItem,
    DATA: DATA_TICKETS_TYPE,
}

/** Color del texto: el de la tabla por defecto; otro fondo (tarjetas de tickets/batch) pasa el suyo */
interface TicketTextProps extends TicketRowProps {
    textClass?: string,
}

const TABLE_TEXT = "text-mizume-primary-foreground"

interface TicketActionsProps extends TicketRowProps {
    processing: boolean,
    onApprove: (id: number) => void,
    /** Importación por CSV: se acepta entera */
    onApproveBatch: (batch: string) => void,
}

/** Ver y, si está pendiente, Aceptar sin abrirlo. Una importación se abre y se acepta entera */
export const TicketActions = ({ ticket, DATA, processing, onApprove, onApproveBatch }: TicketActionsProps) => {
    const batch = ticket.batch
    const name = batch ? DATA.batch.name : `${ticket.name ?? DATA.noName} (#${ticket.id})`

    return (
        <div className="flex gap-2">
            <Link
                href={batch ? route("panel.backoffice.tickets.batch", batch.id) : route("panel.backoffice.tickets.show", ticket.id)}
                title={DATA.index.view}
                aria-label={`${DATA.index.view}: ${name}`}
                className={`${ICON_BTN} bg-btn-info text-btn-info-foreground hover:bg-btn-info-foreground hover:text-btn-info`}
            >
                <Eye size={16} aria-hidden />
            </Link>
            {ticket.status === "pending" && (
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => batch ? onApproveBatch(batch.id) : onApprove(ticket.id)}
                    title={batch ? DATA.batch.accept : DATA.accept}
                    aria-label={`${batch ? DATA.batch.accept : DATA.accept}: ${name}`}
                    className={`${ICON_BTN} cursor-pointer bg-btn-success text-btn-success-foreground hover:bg-btn-success-foreground hover:text-btn-success disabled:cursor-not-allowed disabled:opacity-50`}
                >
                    <Check size={16} aria-hidden />
                </button>
            )}
        </div>
    )
}

/** Ficha del ticket o, si es una importación, cuántas obras, autores y etiquetas lleva */
export const TicketEntity = ({ ticket, DATA, textClass = TABLE_TEXT }: TicketTextProps) => {
    const batch = ticket.batch
    const name = batch ? DATA.batch.name : ticket.name ?? DATA.noName

    return (
        <span className={`flex min-w-0 flex-col gap-0.5 ${textClass}`}>
            <span title={name} className="max-w-[14rem] xl:max-w-xs truncate text-sm font-semibold">{name}</span>
            <span className="text-[11px]">
                {batch ? DATA.batch.counts(batch.works, batch.authors, batch.tags) : DATA.TYPE_LABELS[ticket.type]}
            </span>
        </span>
    )
}

/** Acción, alerta y campos que cambian */
export const TicketChange = ({ ticket, DATA, textClass = TABLE_TEXT }: TicketTextProps) => (
    <span className={`flex min-w-0 flex-col gap-1 ${textClass}`}>
        <span className="flex flex-wrap items-center gap-1">
            <TicketBadge>{DATA.ACTION_LABELS[ticket.action]}</TicketBadge>
            {ticket.flagged && (
                <span className={`${badge} inline-flex items-center gap-1 ${STATUS_CSS.pending}`}>
                    <TriangleAlert size={12} aria-hidden />{DATA.flagged}
                </span>
            )}
        </span>
        {ticket.action === "update" && (
            <span className="max-w-[16rem] truncate text-[11px]">{ticket.fields.map((field) => fieldLabel(field, DATA)).join(", ")}</span>
        )}
        {ticket.batch && ticket.batch.pending > 0 && ticket.batch.pending < ticket.batch.works && (
            <span className="text-[11px]">{DATA.batch.pending(ticket.batch.pending)}</span>
        )}
    </span>
)

interface FilterSelectProps {
    label: string,
    all: string,
    value: string,
    onChange: (v: string) => void,
    options: readonly string[],
    labels: Record<string, string>,
}

const FIELD = "h-10 w-full rounded-md bg-input px-2 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const LABEL = "flex min-w-0 flex-col gap-1 text-xs font-semibold text-mizume-primary-foreground"

const FilterSelect = ({ label, all, value, onChange, options, labels }: FilterSelectProps) => (
    <div className={LABEL}>
        <span aria-hidden="true">{label}</span>
        <AppSelect
            label={label}
            options={[{ value: "", label: all }, ...options.map((option) => ({ value: option, label: labels[option] }))]}
            value={value}
            onChange={onChange}
            triggerClassName="text-base font-normal"
        />
    </div>
)

type TicketsTableProps = ReturnType<typeof useTicketsIndex> & {
    tickets: TicketListItem[],
    DATA: DATA_TICKETS_TYPE,
}

export function TicketsTable({ tickets, DATA, values, setValue, onFilter, onReset }: TicketsTableProps) {
    const TEXT = DATA.index
    const { processing, approve, approveBatch } = useTicketResolve()

    const userName = (ticket: TicketListItem) => ticket.user?.name ?? DATA.noUser

    return (
        <div className="@container md:col-span-2 bg-mizume-primary border border-border rounded-xl overflow-hidden shadow-sm">

            {/* Filtros: nada se pide al servidor hasta pulsar Aplicar (o Enter en el buscador) */}
            <div className="flex flex-col gap-3 border-b border-border bg-gradient-to-r from-accent/40 to-transparent px-4 py-3 @2xl:px-5 @2xl:py-4">
                <div className="grid grid-cols-1 items-center gap-3 @3xl:grid-cols-[18rem_minmax(0,1fr)]">
                    <div className="h-16 flex flex-col justify-center bg-mizume-fourthary p-2 rounded-2xl">
                        <div className="w-full bg-mizume-primary text-mizume-primary rounded-2xl">
                            <FilterSearch
                                search={values.search}
                                onFilter={onFilter}
                                setSearch={(v) => setValue("search", v)}
                                content="bg-input-border rounded-md p-1"
                                inputClass="w-full bg-input text-input-foreground placeholder:text-input-placeholder p-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                                placeholder={TEXT.search}
                            />
                        </div>
                    </div>
                    <div className="min-w-0">
                        <BlocTabs
                            tabs={TICKET_TABS}
                            labels={TEXT.TAB_LABELS}
                            value={values.status}
                            onChange={(v) => setValue("status", v)}
                            className="hidden @3xl:flex w-full flex-row h-16 items-center rounded-2xl bg-mizume-fourthary px-4 py-2"
                        />
                        <BlocSelectTabs
                            tabs={TICKET_TABS}
                            labels={TEXT.TAB_LABELS}
                            value={values.status}
                            onChange={(v) => setValue("status", v)}
                            className="@3xl:hidden w-full"
                        />
                    </div>
                </div>

                <div className="grid grid-cols-2 items-end gap-3 @3xl:grid-cols-5">
                    <FilterSelect label={TEXT.type} all={TEXT.all} value={values.type} onChange={(v) => setValue("type", v)} options={TICKET_TYPES} labels={DATA.TYPE_LABELS} />
                    <FilterSelect label={TEXT.action} all={TEXT.all} value={values.action} onChange={(v) => setValue("action", v)} options={TICKET_ACTIONS} labels={DATA.ACTION_LABELS} />
                    <FilterSelect label={TEXT.source} all={TEXT.all} value={values.source} onChange={(v) => setValue("source", v)} options={TICKET_SOURCES} labels={DATA.SOURCE_LABELS} />
                    <label className={LABEL}>
                        {TEXT.from}
                        <span className="rounded-md bg-input-border p-1">
                            <input type="date" value={values.from} max={values.to || undefined} onChange={(e) => setValue("from", e.target.value)} className={FIELD} />
                        </span>
                    </label>
                    <label className={LABEL}>
                        {TEXT.to}
                        <span className="rounded-md bg-input-border p-1">
                            <input type="date" value={values.to} min={values.from || undefined} onChange={(e) => setValue("to", e.target.value)} className={FIELD} />
                        </span>
                    </label>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <label className="flex cursor-pointer items-center gap-2 text-sm text-mizume-primary-foreground">
                        <AppCheckbox checked={values.flagged} onChange={(flagged) => setValue("flagged", flagged)} />
                        {TEXT.onlyFlagged}
                    </label>
                    <div className="flex gap-3">
                        <Button className="bg-btn-success text-btn-success-foreground hover:bg-btn-success-foreground hover:text-btn-success" onClick={onFilter}>
                            <Filter />
                            {TEXT.apply}
                        </Button>
                        <Button className="bg-btn-danger text-btn-danger-foreground hover:bg-btn-danger-foreground hover:text-btn-danger" onClick={onReset}>
                            <RotateCcwIcon />
                            {TEXT.reset}
                        </Button>
                    </div>
                </div>
            </div>

            {tickets.length === 0 && (
                <BlocTurtleMessage status="dead" text={TEXT.empty} className="text-mizume-primary-foreground" />
            )}

            {/* Tablet/desktop: tabla */}
            {tickets.length > 0 && (
                <div className="hidden md:block overflow-x-auto">
                    <table className="w-full text-left border-collapse">
                        <thead className="bg-accent/20 text-[10px] uppercase tracking-widest text-muted-foreground border-b border-border">
                            <tr>
                                {TEXT.header.map((h) => <th key={h} className="px-4 xl:px-5 py-3 font-semibold whitespace-nowrap">{h}</th>)}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border/50">
                            {tickets.map((ticket) => (
                                <tr key={ticket.id} className="hover-tint [--tint:10%] transition-colors">
                                    <td className="px-4 xl:px-5 py-4"><TicketEntity ticket={ticket} DATA={DATA} /></td>
                                    <td className="px-4 xl:px-5 py-4"><TicketChange ticket={ticket} DATA={DATA} /></td>
                                    <td className="px-4 xl:px-5 py-4">
                                        <p className="max-w-[12rem] truncate text-sm font-semibold text-mizume-primary-foreground">{userName(ticket)}</p>
                                        {ticket.user && <p className="max-w-[12rem] truncate text-[11px] font-light text-mizume-primary-foreground">{ticket.user.email}</p>}
                                    </td>
                                    <td className="px-4 xl:px-5 py-4"><TicketStatusBadge status={ticket.status} DATA={DATA} /></td>
                                    <td className="px-4 xl:px-5 py-4 text-sm font-light whitespace-nowrap text-mizume-primary-foreground">{ticket.created_at}</td>
                                    <td className="px-4 xl:px-5 py-4"><TicketActions ticket={ticket} DATA={DATA} processing={processing} onApprove={approve} onApproveBatch={approveBatch} /></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {/* Mobile: tarjetas */}
            <ul className="md:hidden divide-y divide-border/50">
                {tickets.map((ticket) => (
                    <li key={ticket.id} className="flex items-center gap-3 px-4 py-3">
                        <div className="min-w-0 flex-1 flex flex-col gap-1.5">
                            <TicketEntity ticket={ticket} DATA={DATA} />
                            <p className="truncate text-[11px] font-light text-mizume-primary-foreground">{userName(ticket)} · {ticket.created_at}</p>
                            <TicketChange ticket={ticket} DATA={DATA} />
                            <span><TicketStatusBadge status={ticket.status} DATA={DATA} /></span>
                        </div>
                        <TicketActions ticket={ticket} DATA={DATA} processing={processing} onApprove={approve} onApproveBatch={approveBatch} />
                    </li>
                ))}
            </ul>
        </div>
    )
}
