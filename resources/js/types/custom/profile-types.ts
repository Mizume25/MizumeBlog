/**
 * @fileoverview Types de settings/profile (Settings\ProfileController::edit)
 */

/** EditorRoleService::summary. null para administradores y quien nunca ha publicado ni ha sido editor */
export interface EditorRoleSummary {
    isEditor: boolean,
    keepsPosts: boolean,
    /** Visibles ahora */
    published: number,
    /** Borradores y programados */
    drafts: number,
    /** Días hasta que se borra lo oculto */
    purgeDays: number,
    /** Ocultos, pendientes de borrarse */
    hiddenPending: number,
}

/** Por qué dejó de ser editor (User::editorLeft) */
export interface EditorLeft {
    /** "Y-m-d" */
    date: string,
    byAdmin: boolean,
    /** null si lo pidió él */
    reason: string | null,
}

/** Lo que se pierde al borrar la cuenta */
export interface AccountSummary {
    posts: number,
    comments: number,
    /** Fichas de la comunidad en las que ha colaborado */
    contributions: number,
    isAdmin: boolean,
}

export interface ProfileProps {
    mustVerifyEmail: boolean,
    status?: string,
    birthDate: string | null,
    editorLeft: EditorLeft | null,
    editorRole: EditorRoleSummary | null,
    accountSummary: AccountSummary,
}
