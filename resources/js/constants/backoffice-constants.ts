/**
 * @fileoverview Constantes del backoffice (solo administradores)
 */

import { Lang } from "@/store/lang-store";
import { BackofficePolicy, BackofficeTab } from "@/types/custom/backoffice-types";

/**
 * Valores de las pestañas: compartidos entre idiomas para que el estado
 * no entre en conflicto al cambiar de idioma. Solo se traducen las etiquetas.
 */
export const BACKOFFICE_TABS: readonly BackofficeTab[] = ["admin", "tickets", "reports", "claims", "requests", "accessibility", "policies"]

import type { PinnedListLabels } from "@/components/pinedlist";

/* ───────────── Curación de la home (panel/backoffice/admin) ───────────── */

export const DATA_BACKOFFICE_HOME: Record<Lang, {
    list: PinnedListLabels,
    save: string,
    saving: string,
    reset: string,
    automatic: { off: string, on: string, hintOff: string, hintOn: string },
    /** Aviso sobre la interfaz bloqueada; lastRun = fecha de la última ejecución o null */
    locked: (lastRun: string | null) => string,
}> = {
    es: {
        list: { pinned: "En la home", unpinned: "Obras", prev: "Anterior", next: "Siguiente", page: "Página", pin: "Destacar", unpin: "Quitar de la home", search: "Buscar por título o autor", noResults: "Ninguna obra coincide con la búsqueda", emptyPinned: "No hay obras en la home", emptyUnpinned: "No hay más obras disponibles", reorder: "Arrastra para cambiar el orden" },
        save: "Guardar cambios",
        saving: "Guardando…",
        reset: "Resetear",
        automatic: {
            off: "Automático",
            on: "Automático: activado",
            hintOff: "El sistema elegirá cada día las obras con más actividad",
            hintOn: "Pulsa para volver a elegir las obras a mano",
        },
        locked: (lastRun) => `Home en automático: el sistema elige cada día las obras con más publicaciones recientes${lastRun ? ` (última vez: ${lastRun})` : ""}. Desactiva «Automático» para editarla a mano.`,
    },
    en: {
        list: { pinned: "On the home", unpinned: "Works", prev: "Previous", next: "Next", page: "Page", pin: "Feature", unpin: "Remove from home", search: "Search by title or author", noResults: "No work matches the search", emptyPinned: "There are no works on the home", emptyUnpinned: "No more works available", reorder: "Drag to change the order" },
        save: "Save changes",
        saving: "Saving…",
        reset: "Reset",
        automatic: {
            off: "Automatic",
            on: "Automatic: on",
            hintOff: "The system will pick the most active works every day",
            hintOn: "Press to pick the works by hand again",
        },
        locked: (lastRun) => `Home on automatic: the system picks the works with the most recent posts every day${lastRun ? ` (last run: ${lastRun})` : ""}. Turn off "Automatic" to edit it by hand.`,
    },
}

/* ───────────── Citas (diálogo de panel/backoffice/admin) ───────────── */

export const DATA_BACKOFFICE_QUOTES = {
    es: {
        title: "Citas",
        description: "Frases de cualquier obra, esté o no en la web. Se muestran al azar en el pie de la barra lateral.",
        open: "Gestionar citas",
        count: (n: number) => n === 1 ? "1 cita" : `${n} citas`,
        dialog: { title: "Citas", description: "Elige una cita para editarla o crea una nueva." },
        list: { search: "Buscar por texto, obra o autor", empty: "Aún no hay citas.", noResults: "Ninguna cita coincide con la búsqueda", loading: "Cargando citas…", by: "por" },
        form: {
            create: "Nueva cita",
            edit: "Editar cita",
            new: "Nueva",
            quote: { label: "Cita", es: "Castellano", en: "Inglés", placeholder: "Escribe la cita…", hint: "Basta con un idioma." },
            source_title: { label: "Obra", placeholder: "Título de la obra" },
            source_author: { label: "Autor", placeholder: "Nombre del autor" },
            save: "Guardar",
            add: "Añadir cita",
            saving: "Guardando…",
            delete: "Borrar",
            confirm: { title: "¿Borrar la cita?", text: "Se borrará para siempre." },
        },
    },
    en: {
        title: "Quotes",
        description: "Lines from any work, whether or not it is on the site. One is shown at random in the sidebar footer.",
        open: "Manage quotes",
        count: (n: number) => n === 1 ? "1 quote" : `${n} quotes`,
        dialog: { title: "Quotes", description: "Pick a quote to edit it or create a new one." },
        list: { search: "Search by text, work or author", empty: "No quotes yet.", noResults: "No quote matches the search", loading: "Loading quotes…", by: "by" },
        form: {
            create: "New quote",
            edit: "Edit quote",
            new: "New",
            quote: { label: "Quote", es: "Spanish", en: "English", placeholder: "Write the quote…", hint: "One language is enough." },
            source_title: { label: "Work", placeholder: "Title of the work" },
            source_author: { label: "Author", placeholder: "Author's name" },
            save: "Save",
            add: "Add quote",
            saving: "Saving…",
            delete: "Delete",
            confirm: { title: "Delete the quote?", text: "It will be deleted forever." },
        },
    },
}

export type DATA_BACKOFFICE_QUOTES_TYPE = typeof DATA_BACKOFFICE_QUOTES.es

export const DATA_BACKOFFICE: Record<Lang, {
    /** Primera miga de pan (pestaña admin) */
    root: string,
    heads: Record<BackofficeTab, string>,
    failedJobs: (n: number) => string,
    TAB_LABELS: Record<BackofficeTab, string>,
}> = {
    es: {
        root: "Backoffice",
        failedJobs: (n: number) => n === 1 ? "Un correo o tarea en segundo plano ha fallado y no se volverá a intentar. Míralo en el servidor con" : `${n} correos o tareas en segundo plano han fallado y no se volverán a intentar. Míralos en el servidor con`,
        heads: {
            admin: "Backoffice · Administración",
            tickets: "Backoffice · Tickets",
            reports: "Backoffice · Reportes",
            claims: "Backoffice · Claims",
            requests: "Backoffice · Solicitudes de editor",
            accessibility: "Backoffice · Accesibilidad web",
            policies: "Backoffice · Políticas",
        },
        TAB_LABELS: {
            admin: "Administración",
            tickets: "Tickets",
            reports: "Reportes",
            claims: "Claims",
            requests: "Solicitudes",
            accessibility: "Accesibilidad",
            policies: "Políticas",
        },
    },
    en: {
        root: "Backoffice",
        failedJobs: (n: number) => n === 1 ? "An email or background task has failed and won't be retried. Check it on the server with" : `${n} emails or background tasks have failed and won't be retried. Check them on the server with`,
        heads: {
            admin: "Backoffice · Admin",
            tickets: "Backoffice · Tickets",
            reports: "Backoffice · Reports",
            claims: "Backoffice · Claims",
            requests: "Backoffice · Editor requests",
            accessibility: "Backoffice · Web accessibility",
            policies: "Backoffice · Policies",
        },
        TAB_LABELS: {
            admin: "Admin",
            tickets: "Tickets",
            reports: "Reports",
            claims: "Claims",
            requests: "Requests",
            accessibility: "Accessibility",
            policies: "Policies",
        },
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
        header: ["Usuario", "Rol", "Verificado", "Registro", "Posts", "Destacados", "Acciones"],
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
            edit: "Editar usuario",
        },
        featuredInline: "destacados",
        edit: {
            title: (name: string) => `Editar a ${name}`,
            description: "Cambia su rol y cuántos posts puede destacar a la vez.",
            role: "Rol",
            roleSelf: "No puedes cambiar tu propio rol.",
            adminWarning: "Este usuario tendrá acceso total al backoffice.",
            quota: "Límite de destacados",
            strikes: (l: number, m: number, s: number) => `Faltas activas: Leves ${l} · Medias ${m} · Severas ${s}`,
            unban: "Quitar el bloqueo y sus faltas",
            quotaHelp: (used: number) => `Ahora usa ${used}. Si lo bajas por debajo, se quitarán automáticamente los que sobren.`,
            cancel: "Cancelar",
            save: "Guardar",
            saving: "Guardando…",
        },
    },
    en: {
        title: "Users Table",
        header: ["User", "Role", "Verified", "Joined", "Posts", "Featured", "Actions"],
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
            edit: "Edit user",
        },
        featuredInline: "featured",
        edit: {
            title: (name: string) => `Edit ${name}`,
            description: "Change their role and how many posts they can feature at once.",
            role: "Role",
            roleSelf: "You cannot change your own role.",
            adminWarning: "This user will have full access to the backoffice.",
            quota: "Featured limit",
            strikes: (l: number, m: number, s: number) => `Active strikes: Light ${l} · Medium ${m} · Severe ${s}`,
            unban: "Remove the block and its strikes",
            quotaHelp: (used: number) => `Currently using ${used}. If you lower it below that, the extra ones are removed automatically.`,
            cancel: "Cancel",
            save: "Save",
            saving: "Saving…",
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

/* ───────────── Políticas de la web (panel/backoffice/policies) ───────────── */

export const DATA_BACKOFFICE_POLICIES = {
    es: {
        title: "Políticas",
        subtitle: "Pulsa una política para editarla.",
        empty: "No hay políticas.",
        create: "Nueva política",
        edit: "Editar",
        view: "Ver",
        noDescription: "Sin descripción",
        updated: "Actualizado",
        status: { published: "Publicada", scheduled: "Programada", draft: "Borrador" } as Record<BackofficePolicy["status"], string>,
        audience: { users: "Para usuarios", editors: "Para editores" },
        delete: {
            label: "Borrar",
            title: "¿Borrar esta política?",
            text: "Dejará de verse en la web. Podrás restaurarla desde la papelera.",
        },
        trash: { title: "Papelera", subtitle: "Estas políticas no se ven en la web.", deleted: "Borrada", restore: "Restaurar" },
    },
    en: {
        title: "Policies",
        subtitle: "Click a policy to edit it.",
        empty: "There are no policies.",
        create: "New policy",
        edit: "Edit",
        view: "View",
        noDescription: "No description",
        updated: "Updated",
        status: { published: "Published", scheduled: "Scheduled", draft: "Draft" } as Record<BackofficePolicy["status"], string>,
        audience: { users: "For users", editors: "For editors" },
        delete: {
            label: "Delete",
            title: "Delete this policy?",
            text: "It will no longer be visible on the site. You can restore it from the trash.",
        },
        trash: { title: "Trash", subtitle: "These policies are not visible on the site.", deleted: "Deleted", restore: "Restore" },
    },
}
