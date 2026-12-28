/**
 * @fileoverview Piezas de "Mis faltas": contadores con barra y lista de faltas activas
 */
import { Link } from "@inertiajs/react"
import { Info, OctagonAlert, TriangleAlert } from "lucide-react"
import { STRIKES_CONSTANTS } from "@/constants/strikes-constants"
import type { Lang } from "@/store/lang-store"
import type { StrikeCounts, StrikeRecord, StrikeSeverity } from "@/types/custom/strikes-types"

type Texts = typeof STRIKES_CONSTANTS.es

/** Color sólido por gravedad (el texto y el icono la repiten: no depende solo del color) */
const SEVERITY_CSS: Record<StrikeSeverity, string> = {
    light: "bg-btn-info text-btn-info-foreground border-btn-info",
    medium: "bg-btn-warning text-btn-warning-foreground border-btn-warning",
    severe: "bg-btn-danger text-btn-danger-foreground border-btn-danger",
}
const BAR_CSS: Record<StrikeSeverity, string> = {
    light: "bg-btn-info",
    medium: "bg-btn-warning",
    severe: "bg-btn-danger",
}
const SEVERITY_ICON = { light: Info, medium: TriangleAlert, severe: OctagonAlert }

/** "2026-12-19" a fecha legible en el idioma activo */
const formatDate = (day: string, lang: Lang) =>
    new Date(`${day}T00:00:00`).toLocaleDateString(lang, { dateStyle: "medium" })

export const SeverityBadge = ({ severity, T }: { severity: StrikeSeverity, T: Texts }) => {
    const Icon = SEVERITY_ICON[severity]
    return (
        <span className={`inline-flex items-center gap-1 whitespace-nowrap rounded-full border px-2 py-1 text-micro font-bold ${SEVERITY_CSS[severity]}`}>
            <Icon className="size-icon-sm" aria-hidden />
            {T.severitySingle[severity]}
        </span>
    )
}

interface CounterProps {
    severity: StrikeSeverity,
    count: number,
    limit: number,
    banDays: number,
    T: Texts,
}

/** Contador "3 de 10" con barra de progreso y la consecuencia al llegar al límite */
export const StrikeCounter = ({ severity, count, limit, banDays, T }: CounterProps) => {
    const percent = limit > 0 ? Math.min(100, Math.round((count / limit) * 100)) : 0
    const label = `${T.severity[severity]}: ${T.progress(count, limit)}`

    return (
        <li className="min-w-0 rounded-xl bg-mizume-primary p-3 text-mizume-primary-foreground">
            <p className="text-xs font-bold uppercase tracking-wide">{T.severity[severity]}</p>
            <p className="text-2xl font-bold">{T.progress(count, limit)}</p>
            <div
                role="progressbar"
                aria-label={label}
                aria-valuemin={0}
                aria-valuemax={limit}
                aria-valuenow={Math.min(count, limit)}
                aria-valuetext={T.progress(count, limit)}
                className="my-2 h-3 w-full overflow-hidden rounded-full border border-border bg-secondary"
            >
                <div className={`h-full ${BAR_CSS[severity]}`} style={{ width: `${percent}%` }} />
            </div>
            <p className="text-xs">{T.consequence(severity, limit, banDays)}</p>
        </li>
    )
}

export const StrikeCounters = ({ counts, limits, banDays, severities, T }: {
    counts: StrikeCounts, limits: StrikeCounts, banDays: number, severities: StrikeSeverity[], T: Texts,
}) => (
    <ul className="grid grid-cols-1 gap-3 sm:grid-cols-3">
        {severities.map((s) => (
            <StrikeCounter key={s} severity={s} count={counts[s]} limit={limits[s]} banDays={banDays} T={T} />
        ))}
    </ul>
)

/** Lista de faltas activas */
export const StrikeList = ({ strikes, lang, T }: { strikes: StrikeRecord[], lang: Lang, T: Texts }) => (
    <ul className="space-y-3">
        {strikes.map((s) => (
            <li key={s.id} className="min-w-0 rounded-xl bg-mizume-primary p-3 text-mizume-primary-foreground">
                <div className="flex flex-wrap items-center gap-2">
                    <SeverityBadge severity={s.severity} T={T} />
                    {s.attempts > 1 && <span className="text-xs font-semibold">{T.attempts(s.attempts)}</span>}
                </div>
                <p className="mt-2 break-words text-sm font-semibold">{T.types[s.type]}</p>
                {s.post && (
                    <p className="mt-1 break-words text-sm">
                        {T.post}:{" "}
                        {s.post.url
                            ? <Link href={s.post.url} className="font-semibold underline">{s.post.title}</Link>
                            : <span className="font-semibold">{s.post.title}</span>}
                    </p>
                )}
                <p className="mt-2 text-xs">
                    {T.createdAt}: {formatDate(s.created_at, lang)} · {T.expiresAt}: {formatDate(s.expires_at, lang)}
                </p>
            </li>
        ))}
    </ul>
)
