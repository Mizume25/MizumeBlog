/**
 * @fileoverview Types de las claims del backoffice (BackofficeController::claims, ClaimController::show)
 */

import type { ClaimStatusType } from "@/constants/claims-constants"
import type { Media, MediaCredit, Paginated, User } from "../definitions"
import type { BackofficeContextProps } from "./backoffice-types"

type UserRef = Pick<User, "id" | "uuid" | "name">

/** Fila de la lista */
export interface ClaimListItem {
    id: number,
    name: string,
    email: string,
    status: ClaimStatusType,
    /** Sin verificar y con el enlace del email caducado */
    expired: boolean,
    posts_count: number,
    media_count: number,
    /** "Y-m-d" */
    created_at: string,
    reviewed_at: string | null,
}

/** Filtro de la lista. Ausente cuando no se filtra (el backend manda {}) */
export interface ClaimFilter {
    search?: string,
    status?: ClaimStatusType,
}

/** Post reclamado: solo artículos (de obra o de autor) */
export interface ClaimPost {
    id: number,
    /** Ya en el idioma activo */
    title: string,
    article_type: "work" | "author" | null,
    /** Título de la obra o nombre del autor */
    subject: string | null,
    owner: UserRef | null,
    published: boolean,
    /** null si no tiene página pública (p. ej. artículo de autor sin publicar) */
    url: string | null,
}

export type ClaimMedia = Pick<Media, "id" | "name" | "collection_name" | "original_url" | "preview_url"> & {
    credit: MediaCredit | null,
}

/** Ficha completa (fechas "Y-m-d H:i") */
export interface ClaimRecord extends Omit<ClaimListItem, "posts_count" | "media_count" | "reviewed_at"> {
    message: string,
    /** Solo URLs http(s): el resto se descarta en el servidor */
    proofs: string[],
    email_verified_at: string | null,
    verification_expires: string | null,
    /** En revisión: se puede aceptar o rechazar */
    reviewable: boolean,
    reviewed_at: string | null,
    resolution_notes: string | null,
    user: UserRef | null,
    reviewer: UserRef | null,
    posts: ClaimPost[],
    media: ClaimMedia[],
}

/** panel/backoffice/claims */
export interface BackofficeClaimsProps extends BackofficeContextProps {
    paginated: Paginated<ClaimListItem>,
    filters: ClaimFilter,
}

/** panel/backoffice/claims/show */
export interface BackofficeClaimShowProps extends BackofficeContextProps {
    claim: ClaimRecord,
    notesMax: number,
}
