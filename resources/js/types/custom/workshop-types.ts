/**
 * @fileoverview Types del taller (workshop) de editores y administradores
 */
import type { ReportReasonType, ReportStatusType } from "@/constants/reports-constants"
import { WORKSHOP_POST_ORDER_TYPE, WORKSHOP_POST_TABS_TYPE } from "@/constants/workshop-constants"
import { MediaFilter } from "@/constants/media-constants"
import type { ReportOutcomeFields } from "./reports-types"
import { Media, Paginated, PostRecord, Work } from "../definitions"

/** Pestañas del taller: valores fijos, no se traducen (solo sus labels) */
export type WorkShopTab = "manage" | "posts" | "media" | "series" | "reports"

/* ───────────── Props de las páginas que comparten WorkShopLayout ───────────── */

/** Props comunes: las recibe también el layout (Inertia le pasa las props de la página) */
export interface WorkShopContextProps {
    /** Número representativo de cada pestaña (se muestra como insignia) */
    counts: Record<WorkShopTab, number>,
}

/** panel/workshop/manage: resumen de actividad */
export interface WorkShopManageProps extends WorkShopContextProps {
    posts: PostRecord[],
}

export interface StatsPosts {
    publish: number,
    pending:number,
    drafts: number,
    /** En la papelera */
    trash: number,
    comments: number,
} 


export interface WorkShopPostsFilter {
    /** Ausente cuando no hay búsqueda (el backend manda {}) */
    search?: string,
    status?: WORKSHOP_POST_TABS_TYPE,
    /** Orden en servidor (?order=); ausente = "recent" */
    order?: WORKSHOP_POST_ORDER_TYPE
}

/** Cupo de destacados propios del usuario (PanelController::featuredSummary) */
export interface FeaturedSummary {
    /** Máximo que puede destacar él mismo (lo fija un admin) */
    quota: number,
    /** Destacados propios que consumen cupo */
    used: number,
}

/** Post del diálogo de destacados (prop opcional `featuredPosts`) */
export interface FeaturedPost {
    id: number,
    title: string,
    /** Título de la obra */
    subject: string | null,
    /** ISO 8601; null = no está destacado */
    featured_at: string | null,
    /** "Y-m-d" */
    publish_date: string | null,
}

/** panel/workshop/posts */
export interface WorkShopPostsProps extends WorkShopContextProps {
    paginated: Paginated<PostRecord>,
    stats: StatsPosts,
    filter: WorkShopPostsFilter,
    featured: FeaturedSummary,
    /** Opcional: solo llega al abrir el diálogo (only: ['featuredPosts']) */
    featuredPosts?: FeaturedPost[],
}

/** panel/workshop/media */
export interface WorkShopMediaProps extends WorkShopContextProps {
    paginated: Paginated<Media>,
    /** Opciones del select de obra */
    works: Pick<Work, "id" | "title">[],
    filters: MediaFilter
}

/** panel/workshop/reports */
export type WorkShopReportsProps = WorkShopContextProps & {
    paginated: Paginated<ReportOutcomeFields & {
        id: number,
        reason: ReportReasonType,
        status: ReportStatusType,
        media_count: number,
        /** "Y-m-d" */
        created_at: string,
        /** edit_url: null si está en la papelera */
        post: { title: string, edit_url: string | null, view_url: string | null } | null,
        /** Pendiente de él y aún no ha avisado */
        can_mark_done: boolean,
    }>,
}

