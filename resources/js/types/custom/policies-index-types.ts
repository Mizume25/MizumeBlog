/**
 * @fileoverview Tipos de policies/index
 */

import { Paginated, PolicyAudience, Post, User } from "@/types/definitions"

/** Filtros que devuelve PolicyController::index (los mismos que valida PolicyFilterRequest) */
export interface PolicyFilter {
    search?: string | null
    audience?: PolicyAudience | null
}

/** Política del índice: solo trae id, uuid y name de su usuario */
export type PolicyListItem = Post & {
    user: Pick<User, "id" | "uuid" | "name"> | null
    audience: PolicyAudience
}

export interface PoliciesIndexProps {
    paginated: Paginated<PolicyListItem>
    filters: PolicyFilter
    /** Editores y administradores: reciben todas, con filtro y etiqueta de público */
    canFilter: boolean
}
