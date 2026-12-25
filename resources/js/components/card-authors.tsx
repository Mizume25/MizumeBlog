import { DATA_AUTHOR_INDEX_TYPE } from "@/constants/authors-index-constants";
import { AUTHOR_LABELS, BlogItems } from "@/core/desktop/utils-components";
import UnmoderatedNotice from "@/components/unmoderated-notice";
import { TurtleService } from "@/custom/services";
import { Author } from "@/types/definitions";
import { Link } from "@inertiajs/react";
import { BookOpen, Pencil } from "lucide-react";

/**
 * @fileoverview Archivo de el componente 
 */


interface AuthorCardProps {
    author: Author
    avatarUrl?: string | null;
    labels: AUTHOR_LABELS
    /** Textos de los botones en el idioma activo */
    actions: DATA_AUTHOR_INDEX_TYPE['actions']
    /** Muestra el botón Editar (editor o admin); el permiso real lo comprueba el servidor */
    canEdit?: boolean
    /** Sustituye a los botones Ver / Editar (p. ej. "Elegir" en el selector de Crear Post) */
    children?: React.ReactNode
    /** Resalta la tarjeta (autor elegido en el selector) */
    selected?: boolean
}

const ACTION = "flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-bold transition-opacity hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"



export default function AuthorCard({
    author,
    avatarUrl,
    labels,
    actions,
    canEdit = false,
    children,
    selected = false,
}: AuthorCardProps) {

    // Mismo criterio que display_name en el backend
    const name = author.pseudonym || [author.name, author.last_name].filter(Boolean).join(" ")

    // Lo que el autor no tiene no se enseña: ni su etiqueta ni un guion
    const info: Record<string, unknown> = Object.fromEntries(Object.entries({
        name: author.name,
        last_name: author.last_name,
        birth_year: author.birth_year,
        pseudonym: author.pseudonym,
        description: author.description,
    }).filter(([, value]) => value !== null && value !== undefined && value !== ""))

    return (
        // h-full + mt-auto en las acciones: los botones quedan alineados en cada fila del grid
        <article className={`w-full h-full bg-card text-card-foreground rounded-2xl border-2 ${selected ? "border-mizume-tertiary shadow-xl" : "border-transparent"} flex flex-col items-center gap-4 p-6 transition duration-300 ease-out motion-safe:hover:-translate-y-1 hover:border-mizume-tertiary hover:shadow-xl motion-safe:focus-within:-translate-y-1 focus-within:border-mizume-tertiary focus-within:shadow-xl motion-reduce:transition-none`}>
            {/* Sin foto: la tortuga sobre --item-active, oscuro en los dos temas */}
            <div className={`shrink-0 w-24 h-24 sm:w-32 sm:h-32 ${avatarUrl ? "bg-white" : "bg-item-active"} rounded-full overflow-hidden flex items-center justify-center`}>
                {avatarUrl ? (
                    <img
                        src={avatarUrl}
                        alt={name}
                        className="w-full h-full object-cover"
                    />
                ) : (
                    <img
                        src={TurtleService.onPath("smile")}
                        alt=""
                        aria-hidden
                        className="w-3/4 h-3/4 object-contain"
                    />
                )}
            </div>

            {author.status === "pending" && <UnmoderatedNotice compact />}

            <div className="w-full min-w-0">
                <BlogItems
                    data={info}
                    formatKey={(key) => (labels as Record<string, string>)[key] ?? key.replace(/_/g, " ")}
                    // La descripción, tal como se escribió: capitalize es para los nombres
                    formatValue={(value, key) => key === "description" ? <span className="normal-case">{String(value)}</span> : String(value)}
                    keyClass="text-sm capitalize lg:text-md bg-card-muted text-card-muted-foreground rounded-lg p-1"
                    // wrap-anywhere y no break-words: en un grid, break-words deja que una palabra larga ensanche la columna
                    labelClass="justify-self-start wrap-anywhere rounded-lg px-2 py-1 text-sm capitalize lg:px-3 lg:text-md bg-card-muted rounded-lg p-1 text-card-muted-foreground"
                />
            </div>

            {/* Enlaces reales: se pueden abrir en otra pestaña. El aria-label distingue cada tarjeta */}
            <div className="mt-auto w-full flex gap-2 border-t border-current/15 pt-4">
                {children ?? <>
                <Link
                    href={route("authors.show", author.slug)}
                    aria-label={`${actions.show} ${name}`}
                    className={`${ACTION} bg-btn-info text-btn-info-foreground`}
                >
                    <BookOpen aria-hidden className="size-4 shrink-0" />
                    {actions.show}
                </Link>
                {canEdit && (
                    <Link
                        href={route("panel.authors.edit", author.slug)}
                        aria-label={`${actions.edit} ${name}`}
                        className={`${ACTION} bg-mizume-tertiary text-mizume-tertiary-foreground`}
                    >
                        <Pencil aria-hidden className="size-4 shrink-0" />
                        {actions.edit}
                    </Link>
                )}
                </>}
            </div>
        </article>
    );
}