/**
 * @fileoverview Types de los reportes de moderación: formulario del post (works/show/reports)
 * y backoffice (BackofficeController::reports, Admin\ReportController::show)
 */

import type { ReportOutcomeType, ReportReasonType, ReportStatusType } from "@/constants/reports-constants"
import type { Paginated, User } from "../definitions"
import type { BackofficeContextProps } from "./backoffice-types"
import type { ClaimMedia, ClaimPost, RemovedMedia } from "./claims-types"

/** Qué pinta la pestaña de reportes (WorkPostController::reportForm) */
export type ReportFormState = "guest" | "unverified" | "own" | "reported" | "open"

export interface ReportFormProps {
    state: ReportFormState,
    /** Galería del post; vacía salvo en "open" */
    media: ClaimMedia[],
    limits: { messageMin: number, messageMax: number },
}

/** Resultado de un reporte fundado y plazo del autor. Todo null si está pendiente o rechazado */
export interface ReportOutcomeFields {
    outcome: ReportOutcomeType | null,
    /** Lo que se le dijo al autor */
    author_message: string | null,
    /** "Y-m-d". Solo en author_action */
    author_due_at: string | null,
    /** "Y-m-d". Cuándo avisó de que lo había corregido */
    author_done_at: string | null,
}

/** Fila de la lista */
export interface ReportListItem extends ReportOutcomeFields {
    /** Pasó el plazo sin que el autor avisara */
    overdue: boolean,
    id: number,
    reason: ReportReasonType,
    status: ReportStatusType,
    /** null si quien reportó borró su cuenta */
    reporter: Pick<User, "name" | "email"> | null,
    /** Ya en el idioma activo; null si el post no existe */
    post_title: string | null,
    media_count: number,
    /** "Y-m-d" */
    created_at: string,
}

/** Filtro de la lista. Ausente cuando no se filtra (el backend manda {}) */
export interface ReportFilter {
    search?: string,
    status?: ReportStatusType,
    reason?: ReportReasonType,
    /** Solo los pendientes del autor */
    awaiting?: boolean,
}

type UserRef = Pick<User, "id" | "uuid" | "name">

/** Ficha completa (fechas "Y-m-d H:i") */
export interface ReportRecord extends ReportOutcomeFields {
    overdue: boolean,
    id: number,
    reason: ReportReasonType,
    status: ReportStatusType,
    message: string,
    created_at: string,
    /** Pendiente: se puede cerrar */
    reviewable: boolean,
    resolved_at: string | null,
    resolution_notes: string | null,
    user: (UserRef & Pick<User, "email">) | null,
    resolver: UserRef | null,
    posts: ClaimPost[],
    media: ClaimMedia[],
    removed_media: RemovedMedia[],
}

/** panel/backoffice/reports */
export interface BackofficeReportsProps extends BackofficeContextProps {
    paginated: Paginated<ReportListItem>,
    filters: ReportFilter,
}

/** panel/backoffice/reports/show */
export interface BackofficeReportShowProps extends BackofficeContextProps {
    report: ReportRecord,
    notesMax: number,
}
