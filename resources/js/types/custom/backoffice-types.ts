/**
 * @fileoverview Types del backoffice (solo administradores)
 */

import type { PinnedWork } from "@/components/pinedlist"
import type { ConsentTermRecord, Paginated, User } from "../definitions"
import type { UserRoleType } from "@/constants/backoffice-constants"

/** Pestañas del backoffice: valores fijos, no se traducen (solo sus labels) */
export type BackofficeTab = "admin" | "tickets" | "reports" | "claims" | "accessibility" | "policies"

/** Fila de la tabla de usuarios (BackofficeController::users) */
export type BackofficeUser = Pick<User, "id" | "uuid" | "name" | "email" | "avatar"> & {
    role: UserRoleType,
    /** "Y-m-d" o null si no ha verificado el email */
    email_verified_at: string | null,
    /** "Y-m-d" */
    created_at: string,
    posts_count: number,
    /** Su email está en banned_users */
    banned: boolean,
}

/** Filtro de la tabla de usuarios. Ausente cuando no se filtra (el backend manda {}) */
export interface BackofficeUserFilter {
    search?: string,
    role?: UserRoleType,
}

/* ───────────── Props de las páginas que comparten BackofficeLayout ───────────── */

/** Props comunes: las recibe también el layout (Inertia le pasa las props de la página) */
export interface BackofficeContextProps {
    /** Pendientes de cada pestaña (insignia). Una pestaña sin número no muestra insignia (tickets, por ahora) */
    counts: Partial<Record<BackofficeTab, number>>,
}

/** panel/backoffice/admin */
export interface BackofficeAdminProps extends BackofficeContextProps {
    /** Todas las obras (sin paginar): la paginación de PinnedList es en cliente */
    works: PinnedWork[],
    /** Usuarios paginados en servidor (?search=, ?role=, ?page=) */
    users: Paginated<BackofficeUser>,
    userFilter: BackofficeUserFilter,
}

/** panel/backoffice/tickets */
export type BackofficeTicketsProps = BackofficeContextProps

/** panel/backoffice/reports */
export type BackofficeReportsProps = BackofficeContextProps

/** panel/backoffice/claims */
export type BackofficeClaimsProps = BackofficeContextProps

/** Post legality en la lista de accesibilidad (BackofficeController::legalities) */
export interface BackofficeLegality {
    id: number,
    /** Ya en el idioma activo */
    title: string,
    description: string | null,
    /** "Y-m-d" */
    updated_at: string | null,
}

/** panel/backoffice/accessibility */
export interface BackofficeAccessibilityProps extends BackofficeContextProps {
    legalities: BackofficeLegality[],
    /** Términos y condiciones de uso (consent_terms), activos e inactivos */
    termsList: ConsentTermRecord[],
}

/** panel/backoffice/policies */
export type BackofficePoliciesProps = BackofficeContextProps
