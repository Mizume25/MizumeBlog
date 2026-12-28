/**
 * @fileoverview Acceso a los tickets en la cabecera, con los pendientes. Solo administradores.
 * La ruta lo exige igualmente (role:admin).
 */

import { SharedData } from "@/types"
import { Link, usePage } from "@inertiajs/react"
import { TicketCheck } from "lucide-react"

export default function TicketsLink({ label }: { label: string }) {
    const { auth, pendingTickets } = usePage<SharedData>().props

    if (auth.user?.role !== "admin") return null

    return (
        <Link
            href={route("panel.backoffice.tickets")}
            aria-label={pendingTickets ? `${label} (${pendingTickets})` : label}
            title={label}
            className="size-control-sm relative inline-flex shrink-0 items-center justify-center rounded-md bg-mizume-primary text-mizume-primary-foreground transition-colors hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
        >
            <TicketCheck className="size-icon" aria-hidden="true" />
            {!!pendingTickets && (
                <span aria-hidden="true" className="absolute -right-1.5 -top-1.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-btn-danger px-1 text-micro font-bold text-btn-danger-foreground">
                    {pendingTickets > 99 ? "99+" : pendingTickets}
                </span>
            )}
        </Link>
    )
}
