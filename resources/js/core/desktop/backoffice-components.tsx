/**
 * @fileoverview Componentes del backoffice: mismos estilos que el taller (workshop-components)
 */

import { BlocSelectTabs, BlocTabs } from "@/blocs/bloc-manage-info"
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { BACKOFFICE_TABS } from "@/constants/backoffice-constants"
import { BackofficeTab } from "@/types/custom/backoffice-types"
import { Link } from "@inertiajs/react"
import { Pencil, Plus, Trash2 } from "lucide-react"
import { ReactNode } from "react"

interface BackofficeHeaderProps {
    labels: Record<BackofficeTab, string>,
    value: BackofficeTab,
    onChange: (v: BackofficeTab) => void,
    counts?: Partial<Record<BackofficeTab, number>>,
}

/** Pestañas del backoffice: BlocTabs en escritorio, BlocSelectTabs en móvil (igual que WorkShopHeader) */
export const BackofficeHeader = ({ labels, value, onChange, counts }: BackofficeHeaderProps) => {
    return (
        <div className="h-20 w-full bg-mizume-primary p-4 rounded-2xl ">
            <BlocTabs
                className="hidden xl:block h-full bg-card rounded-sm font-bold "
                tabClassName="text-card-foreground"
                indicatorClassName="bg-card-foreground"
                tabs={BACKOFFICE_TABS}
                labels={labels}
                value={value}
                onChange={onChange}
                badges={counts}
            />

            <BlocSelectTabs
                className="xl:hidden h-full flex items-center"
                tabs={BACKOFFICE_TABS}
                labels={labels}
                value={value}
                onChange={onChange}
                badges={counts}
            />
        </div>
    )
}

/* ───────────── Listas de contenido (accesibilidad y políticas) ───────────── */

interface ListSectionProps {
    title: string,
    subtitle: string,
    empty: string,
    /** Acción a la derecha del título (p. ej. crear) */
    action?: ReactNode,
    children: ReactNode[],
}

/** Bloque de listado: cabecera + lista (o mensaje si está vacía) */
export const ListSection = ({ title, subtitle, empty, action, children }: ListSectionProps) => (
    <section className="col-span-full w-full flex flex-col gap-4 bg-mizume-secondary p-5 rounded-2xl">
        <header className="flex flex-row flex-wrap items-start justify-between gap-3">
            <div>
                <h2 className="text-title-block font-bold text-mizume-secondary-foreground">{title}</h2>
                <p className="text-xs italic text-mizume-secondary-foreground/80">{subtitle}</p>
            </div>
            {action}
        </header>

        {children.length === 0 ? (
            <BlocTurtleMessage status="dead" text={empty} className="text-mizume-secondary-foreground" />
        ) : (
            <ul className="flex flex-col gap-3">{children}</ul>
        )}
    </section>
)

interface LinkCardProps {
    href: string,
    label: string,
    /** Acciones junto al recuadro (fuera del enlace: un botón no puede ir dentro de un <a>) */
    actions?: ReactNode,
    children: ReactNode,
}

/** Recuadro entero enlazado al formulario de edición */
export const LinkCard = ({ href, label, actions, children }: LinkCardProps) => (
    <li className="flex items-stretch gap-2">
        <Link
            href={href}
            aria-label={label}
            className="group flex min-w-0 flex-1 items-center gap-4 rounded-xl border border-border bg-mizume-primary p-4 text-mizume-primary-foreground transition-all hover:-translate-y-0.5 hover:shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
        >
            <div className="min-w-0 flex-1">{children}</div>
            <span
                aria-hidden="true"
                className="hidden sm:flex size-9 shrink-0 items-center justify-center rounded-lg bg-mizume-fourthary text-mizume-tertiary transition-transform group-hover:scale-105"
            >
                <Pencil className="size-icon" />
            </span>
        </Link>
        {actions}
    </li>
)

interface DeleteButtonProps {
    label: string,
    disabled?: boolean,
    onClick: () => void,
}

/** Papelera roja junto al recuadro (mismo estilo que las acciones de las tablas) */
export const DeleteButton = ({ label, disabled, onClick }: DeleteButtonProps) => (
    <button
        type="button"
        onClick={onClick}
        disabled={disabled}
        aria-label={label}
        title={label}
        className="flex w-11 shrink-0 items-center justify-center rounded-xl border border-border bg-btn-danger text-btn-danger-foreground transition-colors cursor-pointer hover:bg-btn-danger-foreground hover:text-btn-danger focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
    >
        <Trash2 className="size-icon" />
    </button>
)

/** Botón de crear, a la derecha del título de la lista */
export const CreateLink = ({ href, label }: { href: string, label: string }) => (
    <Link
        href={href}
        className="flex min-h-control-sm items-center gap-2 rounded-md border-2 border-black bg-mizume-tertiary px-4 text-sm font-bold text-mizume-tertiary-foreground shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] transition-transform hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
    >
        <Plus aria-hidden className="size-icon" /> {label}
    </Link>
)
