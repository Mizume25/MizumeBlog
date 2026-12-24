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
    /** moderation = retirado por un administrador; los demás, oculto por la baja o el baneo de su autor */
    hidden_reason: "author_left" | "banned" | "account_deletion" | "moderation" | null,
    /** Borrado (soft delete) después de reclamarlo */
    deleted: boolean,
    /** null si no tiene página pública (p. ej. artículo de autor sin publicar, o borrado) */
    url: string | null,
}

/** Copia de una imagen borrada después de reclamarla o reportarla (Media::snapshot) */
export interface RemovedMedia {
    name: string | null,
    collection_name?: string,
    credit?: MediaCredit | null,
    /** "Y-m-d H:i" */
    deleted_at?: string,
}

export type ClaimMedia = Pick<Media, "id" | "name" | "collection_name" | "original_url" | "preview_url"> & {
    credit: MediaCredit | null,
}

/** Qué se reclama: un post (y su galería), una obra (y su portada) u otra página de la web */
export type ClaimTargetType = "post" | "work" | "url"

/** Obra reclamada, en la ficha del backoffice */
export interface ClaimWork {
    id: number,
    title: string,
    deleted: boolean,
    url: string | null,
    edit_url: string | null,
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
    target: ClaimTargetType,
    work: ClaimWork | null,
    target_url: string | null,
    /** Cuándo declaró que actúa de buena fe. null en las anteriores a la declaración */
    good_faith_at: string | null,
    posts: ClaimPost[],
    media: ClaimMedia[],
    /** Imágenes reclamadas que ya se han borrado: solo queda su copia */
    removed_media: RemovedMedia[],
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

/** Post reclamado en el formulario público (Public\ClaimController::create) */
export type ClaimTarget = Pick<ClaimPost, "id" | "title" | "article_type" | "subject" | "url">

/** Límites del formulario: los de StoreClaim */
export interface ClaimLimits {
    nameMin: number,
    nameMax: number,
    messageMin: number,
    messageMax: number,
    proofsMax: number,
    urlMax: number,
}

/** forms/claim: formulario público, solo envío (no hay edición) */
export interface ClaimCreateProps {
    /** Artículos publicados que se pueden reclamar */
    posts: ClaimTarget[],
    /** Post elegido (?post={id}); null al entrar desde el sidebar */
    post: ClaimTarget | null,
    /** Obras que se pueden reclamar (la ficha y su portada) */
    works: ClaimTarget[],
    /** Obra elegida (?work={id}, desde su ficha) */
    work: ClaimTarget | null,
    /** URL de esta web: las páginas reclamadas tienen que ser suyas */
    site: string,
    /** Galería del post elegido: imágenes que se pueden reclamar */
    media: ClaimMedia[],
    /** Con sesión: nombre propuesto y email fijo de la cuenta */
    claimant: { name: string, email: string } | null,
    limits: ClaimLimits,
}
