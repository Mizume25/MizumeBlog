/**
 * @fileoverview Types de los tickets del backoffice (BackofficeController::tickets, EntityRevisionController::show)
 */

import type { TicketTab } from "@/constants/tickets-constants"
import type { Paginated, RevisableType, RevisionAction, RevisionSource, RevisionStatus, User } from "../definitions"
import type { BackofficeContextProps } from "./backoffice-types"

/** Fila de la lista */
export interface TicketListItem {
    id: number,
    type: RevisableType,
    /** Ya en el idioma activo; null si la ficha no existe */
    name: string | null,
    action: RevisionAction,
    status: RevisionStatus,
    source: RevisionSource,
    /** Campos que cambian ("title.es", "authors") */
    fields: string[],
    flagged: boolean,
    /** null: cuenta borrada o cambio del sistema */
    user: Pick<User, "name" | "email"> | null,
    /** "Y-m-d H:i" */
    created_at: string,
}

/** Filtro de la lista. Ausente cuando no se filtra (el backend manda {}) */
export interface TicketFilter {
    search?: string,
    status?: TicketTab,
    type?: RevisableType,
    action?: RevisionAction,
    source?: RevisionSource,
    flagged?: string | boolean,
    /** "Y-m-d" */
    from?: string,
    to?: string,
}

/** Alertas de AnalyzeRevision */
export interface TicketFlags {
    field_cleared?: { fields: string[] },
    text_reduction?: { fields: string[] },
    burst?: { count: number, minutes: number },
}

/** Valor ya legible: las relaciones llegan como lista de nombres */
export type TicketValue = string | string[] | null

type UserRef = Pick<User, "id" | "uuid" | "name">

/** Ficha completa (fechas "Y-m-d H:i") */
export interface TicketRecord extends Omit<TicketListItem, "fields" | "flagged" | "user"> {
    flags: TicketFlags | null,
    user: (UserRef & Pick<User, "email">) | null,
    reviewer: UserRef | null,
    reviewed_at: string | null,
    changes: { field: string, old: TicketValue, new: TicketValue }[],
    /** En la papelera, o imagen que ya no existe */
    deleted: boolean,
    restorable: boolean,
    /** Portada, foto o la propia imagen, tal como está ahora */
    image_url: string | null,
    /** Ticket de una importación: nombre de la fuente («Hardcover»); null si no */
    imported_from: string | null,
    /** null si la ficha está borrada */
    edit_url: string | null,
}

export type RecentTicket = Pick<TicketListItem, "id" | "type" | "name" | "action" | "status" | "created_at">

/** panel/backoffice/tickets */
export interface BackofficeTicketsProps extends BackofficeContextProps {
    paginated: Paginated<TicketListItem>,
    filters: TicketFilter,
}

/** panel/backoffice/tickets/show */
export interface BackofficeTicketShowProps extends BackofficeContextProps {
    ticket: TicketRecord,
    /** Otros tickets pendientes de la misma ficha: se aceptan a la vez */
    others: number,
    recent: RecentTicket[],
}
