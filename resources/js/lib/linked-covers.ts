/**
 * @fileoverview Portadas enlazadas (AniList): se ven desde el servidor de la fuente, sin copiarlas, y pueden desaparecer.
 * Si una no carga, se enseña la tortuga, igual que en una obra sin portada. Un solo aviso para toda la web, en vez de uno por <img>.
 */

import { TurtleService } from "@/custom/services"

/** Igual que AniList::COVER_HOSTS */
const HOSTS = ["s4.anilist.co"]

export function initLinkedCovers() {
    // «error» no sube por el documento: se escucha en la fase de captura
    document.addEventListener("error", ({ target }) => {
        if (target instanceof HTMLImageElement && HOSTS.includes(new URL(target.src, location.href).host)) {
            target.src = TurtleService.onPath("dead")
        }
    }, true)
}
