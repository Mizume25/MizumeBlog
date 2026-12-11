import type { ReportFormProps } from "./reports-types"
import { CommentRecord, Paginated, PostBuild, PostLocales, PostRecord, PostSource, User, WorkRecord } from "../definitions"


/** Pestañas de gestión del post: valores fijos, no se traducen (solo sus labels) */
export type PostManageTab = "posts" | "comments" | "reports"

export interface PostUserFilter {
  search?: string | null,
}

export interface ArticleProps {
  children?: React.ReactNode
  className?: string
}

export interface PageProgressProps {
  /** Sección actual (base 0) */
  section: number
  /** Total de secciones del post */
  total: number
}

/* ───────────── Props de las páginas que comparten WorkShowLayout ───────────── */

/** La obra en la comunidad (WorkController::community): columna derecha de la cabecera */
export interface WorkCommunity {
  posts: number,
  readers: number,
  /** Publicación más reciente; null si no hay ninguna */
  last: { date: string, user: string | null, url: string } | null,
  /** Post de quien mira sobre esta obra (un editor solo escribe uno por obra) */
  ownPost: string | null,
}

/** Props comunes: las recibe también el layout (Inertia le pasa las props de la página) */
export interface WorkShowContextProps {
  work: WorkRecord,
  /** Solo existe en las páginas de un post (posts / comments / reports) */
  post?: PostRecord,
  /** Solo en el listado (works/show/index): en las páginas de un post la cabecera está plegada */
  community?: WorkCommunity,
}

/** works/show/index: listado de posts del work */
export interface WorkShowIndexProps extends WorkShowContextProps {
  community: WorkCommunity,
  paginated: Paginated<PostRecord>,
  users: User[],
  filters: PostUserFilter
}

/** works/show/post: contenido maquetado */
export interface WorkShowPostProps extends WorkShowContextProps {
  post: PostRecord,
  build: PostBuild
  /** Idiomas con contenido: etiquetas ES / EN de la cabecera */
  locales: PostLocales
  /** Contenido para el editor; null si el usuario no es el autor */
  source: PostSource | null
}

/** works/show/comments: hilo de comentarios */
export interface WorkShowCommentsProps extends WorkShowContextProps {
  post: PostRecord,
  comments: CommentRecord[]
}

/** works/show/reports: formulario de reportes (moderación) */
export interface WorkShowReportsProps extends WorkShowContextProps {
  post: PostRecord,
  reportForm: ReportFormProps
}
