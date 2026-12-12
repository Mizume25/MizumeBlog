/**
 * @fileoverview Nombres de las secciones en la miga de pan (prop `routes` de BlogLayout).
 * Solo las secciones comunes: lo propio de cada página (crear, editar…) sigue en sus constantes.
 */

import { Lang } from "@/store/lang-store"

const es = {
    home: "Inicio",
    works: "Obras",
    authors: "Autores",
    posts: "Publicaciones",
    community: "Comunidad",
    workshop: "Taller",
    request_role: "Solicitar ser editor",
}

const en: typeof es = {
    home: "Home",
    works: "Works",
    authors: "Authors",
    posts: "Posts",
    community: "Community",
    workshop: "Workshop",
    request_role: "Request editor role",
}

export const BREADCRUMBS: Record<Lang, typeof es> = { es, en }
