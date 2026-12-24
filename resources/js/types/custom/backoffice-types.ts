/**
 * @fileoverview Types del backoffice (solo administradores)
 */

import type { PinnedWork } from "@/components/pinedlist"
import type { ConsentTermRecord, Paginated, PolicyAudience, PostLocales, User } from "../definitions"
import type { StrikeCounts } from "./strikes-types"
import type { UserRoleType } from "@/constants/backoffice-constants"

/** Pestañas del backoffice: valores fijos, no se traducen (solo sus labels) */
export type BackofficeTab = "admin" | "tickets" | "reports" | "claims" | "requests" | "accessibility" | "policies"

/** Fila de la tabla de usuarios (BackofficeController::users) */
export type BackofficeUser = Pick<User, "id" | "uuid" | "name" | "email" | "avatar"> & {
    role: UserRoleType,
    /** "Y-m-d" o null si no ha verificado el email */
    email_verified_at: string | null,
    /** "Y-m-d" */
    created_at: string,
    posts_count: number,
    /** Artículos de obra, también en la papelera: lo que se borraría con la cuenta o un baneo permanente */
    erasable_posts_count: number,
    comments_count: number,
    /** Destacados propios que puede tener a la vez (0..255; lo fija el admin) */
    featured_quota: number,
    /** Destacados propios puestos por él mismo: los que consumen cupo */
    featured_count: number,
    /** Su email está en banned_users */
    banned: boolean,
    /** El baneo en vigor. manual = lo puso un administrador; purge_at = cuándo se borra su contenido */
    ban: { permanent: boolean, until: string | null, reason: string | null, manual: boolean, purge_at: string | null } | null,
    /** Cuenta a la espera de borrarse */
    deletion_requested: boolean,
    /** false para administradores y uno mismo: no se les puede banear ni borrar */
    can_moderate: boolean,
    /** Faltas activas por gravedad */
    strikes: StrikeCounts,
}

/** Filtro de la tabla de usuarios. Ausente cuando no se filtra (el backend manda {}) */
export interface BackofficeUserFilter {
    search?: string,
    role?: UserRoleType,
}

/* ───────────── Props de las páginas que comparten BackofficeLayout ───────────── */

/** Props comunes: las recibe también el layout (Inertia le pasa las props de la página) */
export interface BackofficeContextProps {
    /** Pendientes de cada pestaña (insignia). Una pestaña sin número no muestra insignia */
    counts: Partial<Record<BackofficeTab, number>>,
}

/** Modo automático de la home (ScheduleController): booted = true bloquea la curación manual */
export interface HomeSchedule {
    booted: boolean,
    /** ISO; null si aún no se ha ejecutado */
    last_run_at: string | null,
}

/** Cita del diálogo de citas (BackofficeController::quotes): quote con los dos idiomas */
export interface QuoteRecord {
    id: number,
    quote: { es?: string, en?: string },
    source_title: string,
    source_author: string,
    /** Nombre de quien la añadió (null si ya no existe) */
    user: string | null,
    /** "Y-m-d" */
    updated_at: string | null,
}

/** panel/backoffice/admin */
/** Copia de seguridad de la base (DatabaseBackupService::all) */
export interface DatabaseBackup {
    name: string,
    /** Bytes */
    size: number,
    /** ISO 8601 */
    created_at: string,
}

export interface BackofficeAdminProps extends BackofficeContextProps {
    /** Últimas copias de seguridad, la más reciente primero */
    backups: DatabaseBackup[],
    /** Todas las obras (sin paginar): la paginación de PinnedList es en cliente */
    works: PinnedWork[],
    homeSchedule: HomeSchedule,
    /** Número de citas (botón del diálogo) */
    quoteCount: number,
    /** Lista de citas: solo llega al abrir el diálogo (Inertia::optional, only: ['quotes']) */
    quotes?: QuoteRecord[],
    /** Usuarios paginados en servidor (?search=, ?role=, ?page=) */
    users: Paginated<BackofficeUser>,
    userFilter: BackofficeUserFilter,
    /** Correos y tareas que no se han podido completar */
    failedJobs: number,
}

/* panel/backoffice/tickets y tickets/show: ver tickets-types.ts */

/* panel/backoffice/reports y reports/show: ver reports-types.ts */

/* panel/backoffice/claims y claims/show: ver claims-types.ts */

/* panel/backoffice/requests: ver editor-request-types.ts */

/** Post legality en la lista de accesibilidad (BackofficeController::legalities) */
export interface BackofficeLegality {
    id: number,
    /** Ya en el idioma activo */
    title: string,
    description: string | null,
    /** "Y-m-d" */
    updated_at: string | null,
    /** Solo contenido legal: último día del aviso en la página de inicio ("Y-m-d"), null si no hay */
    announced_until?: string | null,
}

/** panel/backoffice/accessibility */
/** Tipo de ficha revisada: page = texto del sitio (legal, política, community) */
export type AccessibilityItemType = "work" | "author" | "tag" | "page"

/** Una ficha con algo sin traducir (TranslationAuditService::scan) */
export interface AccessibilityItem {
    type: AccessibilityItemType,
    id: number,
    name: string,
    /** Campo → idiomas en los que está vacío: { sinopsi: ["en"] } */
    missing: Record<string, string[]>,
    /** Su formulario (null si la ficha ya no existe) */
    edit_url: string | null,
}

/** Aviso diario de accesibilidad multilenguaje (BackofficeController::accessibilityReviews) */
export interface AccessibilityReviewRecord {
    id: number,
    /** «Accesibilidad multilenguaje — AAAA-MM-DD» */
    name: string,
    date: string,
    status: "pending" | "resolved",
    total: number,
    /** null en uno cerrado: lo cerró el sistema (hubo uno posterior o ya no faltaba nada) */
    resolved_by: string | null,
    resolved_at: string | null,
    /** Solo el pendiente trae la lista */
    items: AccessibilityItem[],
}

export interface BackofficeAccessibilityProps extends BackofficeContextProps {
    /** Últimos avisos, el más reciente primero */
    reviews: AccessibilityReviewRecord[],
    legalities: BackofficeLegality[],
    /** Términos y condiciones de uso (consent_terms), activos e inactivos */
    termsList: ConsentTermRecord[],
}

/** Política en la lista del backoffice (BackofficeController::policies) */
export interface BackofficePolicy extends BackofficeLegality {
    status: "published" | "scheduled" | "draft",
    audience: PolicyAudience,
    /** "Y-m-d"; null = borrador */
    publish_date: string | null,
    /** Idiomas con contenido */
    locales: PostLocales,
    url: string | null,
}

/** panel/backoffice/policies */
export interface BackofficePoliciesProps extends BackofficeContextProps {
    policies: BackofficePolicy[],
    trash: { id: number, title: string, deleted_at: string }[],
}
