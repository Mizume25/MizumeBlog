/**
 * @fileoverview Types de las solicitudes de editor (forms/request-role y panel/backoffice/requests)
 */

import type { Paginated } from "../definitions"
import type { BackofficeContextProps } from "./backoffice-types"
import type { EditorLeft } from "./profile-types"

/** En qué punto está el usuario (EditorRequest::stateFor). Solo con `open` se enseña el formulario */
export type EditorRequestState = "guest" | "editor" | "unverified" | "pending" | "waiting" | "strikes" | "open"

/** forms/request-role */
export interface RequestRoleProps {
    state: EditorRequestState,
    /** "Y-m-d" de la última solicitud */
    sent_at: string | null,
    /** "Y-m-d": cuándo puede volver a pedirlo tras un rechazo */
    retry_at: string | null,
    /** Respuesta del administrador al rechazo */
    reply: string | null,
    /** Si lo era y ha dejado de serlo */
    editorLeft: EditorLeft | null,
    limits: { min: number, max: number },
}

export interface EditorRequestRecord {
    id: number,
    status: "pending" | "accepted" | "rejected",
    message: string,
    reply: string | null,
    /** "Y-m-d" */
    created_at: string,
    reviewed_at: string | null,
    reviewer: string | null,
    user: { name: string, email: string, since: string | null, comments_count: number, strikes_count: number },
}

/** panel/backoffice/requests */
export interface BackofficeRequestsProps extends BackofficeContextProps {
    paginated: Paginated<EditorRequestRecord>,
    replyMax: number,
}
