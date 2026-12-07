/**
 * @fileoverview Constantes del backoffice (solo administradores)
 */

import { Lang } from "@/store/lang-store";
import { BackofficeTab } from "@/types/custom/backoffice-types";

/**
 * Valores de las pestañas: compartidos entre idiomas para que el estado
 * no entre en conflicto al cambiar de idioma. Solo se traducen las etiquetas.
 */
export const BACKOFFICE_TABS: readonly BackofficeTab[] = ["admin", "tickets", "reports", "claims", "accessibility", "policies"]

export const DATA_BACKOFFICE: Record<Lang, {
    /** Primera miga de pan (pestaña admin) */
    root: string,
    heads: Record<BackofficeTab, string>,
    TAB_LABELS: Record<BackofficeTab, string>,
    /** Aviso de las pestañas aún sin contenido */
    pending: string,
}> = {
    es: {
        root: "Backoffice",
        heads: {
            admin: "Backoffice · Administración",
            tickets: "Backoffice · Tickets",
            reports: "Backoffice · Reportes",
            claims: "Backoffice · Claims",
            accessibility: "Backoffice · Accesibilidad web",
            policies: "Backoffice · Políticas",
        },
        TAB_LABELS: {
            admin: "Administración",
            tickets: "Tickets",
            reports: "Reportes",
            claims: "Claims",
            accessibility: "Accesibilidad web",
            policies: "Políticas",
        },
        pending: "Sección en construcción.",
    },
    en: {
        root: "Backoffice",
        heads: {
            admin: "Backoffice · Admin",
            tickets: "Backoffice · Tickets",
            reports: "Backoffice · Reports",
            claims: "Backoffice · Claims",
            accessibility: "Backoffice · Web accessibility",
            policies: "Backoffice · Policies",
        },
        TAB_LABELS: {
            admin: "Admin",
            tickets: "Tickets",
            reports: "Reports",
            claims: "Claims",
            accessibility: "Web accessibility",
            policies: "Policies",
        },
        pending: "Section under construction.",
    },
}

export type DATA_BACKOFFICE_TYPE = typeof DATA_BACKOFFICE.es


/* ───────────── Tabla de usuarios (panel/backoffice/admin) ───────────── */

/** Roles de usuario (enum UserRole del backend) */
export const USER_ROLES = ["user", "editor", "admin"] as const
export type UserRoleType = typeof USER_ROLES[number]

/** Pestañas del filtro de rol: "all" = sin filtro */
export const BACKOFFICE_USER_TABS = ["all", ...USER_ROLES] as const
export type BackofficeUserTab = typeof BACKOFFICE_USER_TABS[number]

export const DATA_USERS_TABLE = {
    es: {
        title: "Tabla de Usuarios",
        header: ["Usuario", "Rol", "Verificado", "Registro", "Posts", "Acciones"],
        search: "Buscar por nombre o email...",
        apply: "Aplicar",
        reset: "Resetear",
        empty: "No hay usuarios que coincidan con el filtro.",
        TAB_LABELS: {
            all: "Todos",
            user: "Usuarios",
            editor: "Editores",
            admin: "Admins",
        } as Record<BackofficeUserTab, string>,
        ROLE_LABELS: {
            user: "Usuario",
            editor: "Editor",
            admin: "Admin",
        } as Record<UserRoleType, string>,
        verified: "Verificado",
        unverified: "Sin verificar",
        banned: "Baneado",
        actions: {
            profile: "Ver perfil",
            report: "Reportar",
            delete: "Borrar cuenta",
        },
    },
    en: {
        title: "Users Table",
        header: ["User", "Role", "Verified", "Joined", "Posts", "Actions"],
        search: "Search by name or email...",
        apply: "Apply",
        reset: "Reset",
        empty: "No users match the filter.",
        TAB_LABELS: {
            all: "All",
            user: "Users",
            editor: "Editors",
            admin: "Admins",
        } as Record<BackofficeUserTab, string>,
        ROLE_LABELS: {
            user: "User",
            editor: "Editor",
            admin: "Admin",
        } as Record<UserRoleType, string>,
        verified: "Verified",
        unverified: "Unverified",
        banned: "Banned",
        actions: {
            profile: "View profile",
            report: "Report",
            delete: "Delete account",
        },
    },
}

export type DATA_USERS_TABLE_TYPE = typeof DATA_USERS_TABLE.es


/* ───────────── Lista de posts legality (panel/backoffice/accessibility) ───────────── */

export const DATA_LEGALITIES = {
    es: {
        title: "Contenido legal",
        subtitle: "Pulsa una publicación para editarla.",
        empty: "No hay publicaciones legales.",
        noDescription: "Sin descripción",
        updated: "Actualizado",
        edit: "Editar",
        terms: {
            title: "Términos y condiciones de uso",
            subtitle: "Las condiciones que se aceptan en los formularios. Pulsa una para editarla.",
            empty: "No hay términos.",
            create: "Nuevo término",
            active: "Activo",
            inactive: "Inactivo",
            position: "Posición",
        },
    },
    en: {
        title: "Legal content",
        subtitle: "Click a post to edit it.",
        empty: "There are no legal posts.",
        noDescription: "No description",
        updated: "Updated",
        edit: "Edit",
        terms: {
            title: "Terms and conditions of use",
            subtitle: "The terms accepted in the forms. Click one to edit it.",
            empty: "There are no terms.",
            create: "New term",
            active: "Active",
            inactive: "Inactive",
            position: "Position",
        },
    },
}
