/**
 * @fileoverview Lista de claims del backoffice (panel/backoffice/claims).
 * Misma estructura y estilos que la tabla de usuarios (bloc-users): filtros, tabla en tablet/desktop y tarjetas en mobile.
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { BlocSelectTabs, BlocTabs } from "@/blocs/bloc-manage-info"
import { Button } from "@/components/animate-ui/components/buttons/button"
import { CLAIM_TABS, ClaimStatusType, DATA_CLAIMS_TYPE } from "@/constants/claims-constants"
import { FilterSearch } from "@/core/desktop/utils-components"
import type useClaimsIndex from "@/hooks/custom/use-claims-index"
import { ClaimListItem } from "@/types/custom/claims-types"
import { Link } from "@inertiajs/react"
import { Eye, Filter, Images, NotebookText, RotateCcwIcon } from "lucide-react"

const badge = "text-[11px] font-bold px-2 py-1 rounded-full border whitespace-nowrap"

const STATUS_CSS: Record<ClaimStatusType, string> = {
    under_review: "text-btn-warning-foreground bg-btn-warning border-btn-warning",
    pending_verification: "text-accent-foreground bg-accent border-accent",
    approved: "text-btn-success-foreground bg-btn-success border-btn-success",
    rejected: "text-btn-danger-foreground bg-btn-danger border-btn-danger",
}

interface ClaimStatusBadgeProps {
    status: ClaimStatusType,
    expired?: boolean,
    DATA: DATA_CLAIMS_TYPE,
}

/** Estado de la claim; una sin verificar con el enlace caducado lo indica aparte */
export const ClaimStatusBadge = ({ status, expired = false, DATA }: ClaimStatusBadgeProps) => (
    <span className="inline-flex flex-wrap gap-1">
        <span className={`${badge} ${STATUS_CSS[status]}`}>{DATA.STATUS_LABELS[status]}</span>
        {expired && <span className={`${badge} text-btn-danger-foreground bg-btn-danger border-btn-danger`}>{DATA.expired}</span>}
    </span>
)

/** Qué reclama: número de posts e imágenes */
const ClaimTargets = ({ claim, DATA }: { claim: ClaimListItem, DATA: DATA_CLAIMS_TYPE }) => (
    <span className="flex flex-wrap items-center gap-3 text-sm text-mizume-primary-foreground">
        <span className="inline-flex items-center gap-1"><NotebookText aria-hidden className="size-4" />{claim.posts_count} {DATA.index.posts}</span>
        <span className="inline-flex items-center gap-1"><Images aria-hidden className="size-4" />{claim.media_count} {DATA.index.media}</span>
    </span>
)

const ClaimView = ({ claim, DATA }: { claim: ClaimListItem, DATA: DATA_CLAIMS_TYPE }) => (
    <Link
        href={route("panel.backoffice.claims.show", claim.id)}
        title={DATA.index.view}
        aria-label={`${DATA.index.view}: ${claim.name}`}
        className="size-9 md:size-8 shrink-0 flex items-center justify-center border border-border rounded bg-btn-info text-btn-info-foreground transition-colors hover:bg-btn-info-foreground hover:text-btn-info focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
    >
        <Eye size={16} aria-hidden />
    </Link>
)

type ClaimsTableProps = Omit<ReturnType<typeof useClaimsIndex>, "statusTab"> & {
    claims: ClaimListItem[],
    statusTab: ReturnType<typeof useClaimsIndex>["statusTab"],
    DATA: DATA_CLAIMS_TYPE,
}

export function ClaimsTable({ claims, DATA, search, setSearch, onFilter, statusTab, onTab, onReset }: ClaimsTableProps) {
    const TEXT = DATA.index

    return (
        <div className="@container md:col-span-2 bg-mizume-primary border border-border rounded-xl overflow-hidden shadow-sm">

            {/* Filtros: buscador | estado | aplicar | reset (estado: select hasta @5xl, pestañas desde @5xl) */}
            <div className="grid grid-cols-2 items-center gap-3 px-4 py-3 @2xl:px-5 @2xl:py-4 @2xl:grid-cols-[16rem_minmax(0,1fr)_auto_auto] @5xl:grid-cols-[18rem_minmax(0,1fr)_auto_auto] border-b border-border bg-gradient-to-r from-accent/40 to-transparent">
                <div className="col-span-2 @2xl:col-span-1 h-16 flex flex-col justify-center bg-mizume-fourthary p-2 rounded-2xl">
                    <div className="w-full bg-mizume-primary text-mizume-primary rounded-2xl">
                        <FilterSearch
                            search={search}
                            onFilter={onFilter}
                            setSearch={setSearch}
                            content="bg-input-border rounded-md p-1"
                            inputClass="w-full bg-input text-input-foreground placeholder:text-input-placeholder p-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                            placeholder={TEXT.search}
                        />
                    </div>
                </div>

                <div className="col-span-2 @2xl:col-span-1 min-w-0">
                    <BlocTabs
                        tabs={CLAIM_TABS}
                        labels={TEXT.TAB_LABELS}
                        value={statusTab}
                        onChange={onTab}
                        className="hidden @5xl:flex w-full flex-row h-16 items-center rounded-2xl bg-mizume-fourthary px-4 py-2"
                    />
                    <BlocSelectTabs
                        tabs={CLAIM_TABS}
                        labels={TEXT.TAB_LABELS}
                        value={statusTab}
                        onChange={onTab}
                        className="@5xl:hidden w-full"
                    />
                </div>

                <Button className="w-full bg-btn-success text-btn-success-foreground hover:bg-btn-success-foreground hover:text-btn-success" onClick={onFilter}>
                    <Filter />
                    {TEXT.apply}
                </Button>
                <Button className="w-full bg-btn-danger text-btn-danger-foreground hover:bg-btn-danger-foreground hover:text-btn-danger" onClick={onReset}>
                    <RotateCcwIcon />
                    {TEXT.reset}
                </Button>
            </div>

            {claims.length === 0 && (
                <BlocTurtleMessage status="dead" text={TEXT.empty} className="text-mizume-primary-foreground" />
            )}

            {/* Tablet/desktop: tabla */}
            {claims.length > 0 && (
                <div className="hidden md:block overflow-x-auto">
                    <table className="w-full text-left border-collapse">
                        <thead className="bg-accent/20 text-[10px] uppercase tracking-widest text-muted-foreground border-b border-border">
                            <tr>
                                {TEXT.header.map((h) => <th key={h} className="px-4 xl:px-5 py-3 font-semibold whitespace-nowrap">{h}</th>)}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border/50">
                            {claims.map((claim) => (
                                <tr key={claim.id} className="hover-tint [--tint:10%] transition-colors">
                                    <td className="px-4 xl:px-5 py-4">
                                        <p title={claim.name} className="max-w-[16rem] xl:max-w-sm truncate text-sm font-semibold text-mizume-primary-foreground">{claim.name}</p>
                                        <p title={claim.email} className="max-w-[16rem] xl:max-w-sm truncate text-[11px] font-light text-mizume-primary-foreground">{claim.email}</p>
                                    </td>
                                    <td className="px-4 xl:px-5 py-4"><ClaimStatusBadge status={claim.status} expired={claim.expired} DATA={DATA} /></td>
                                    <td className="px-4 xl:px-5 py-4"><ClaimTargets claim={claim} DATA={DATA} /></td>
                                    <td className="px-4 xl:px-5 py-4 text-sm font-light whitespace-nowrap text-mizume-primary-foreground">{claim.created_at}</td>
                                    <td className="px-4 xl:px-5 py-4"><ClaimView claim={claim} DATA={DATA} /></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {/* Mobile: tarjetas */}
            <ul className="md:hidden divide-y divide-border/50">
                {claims.map((claim) => (
                    <li key={claim.id} className="flex items-center gap-3 px-4 py-3">
                        <div className="min-w-0 flex-1 flex flex-col gap-1.5">
                            <p className="truncate text-sm font-semibold text-mizume-primary-foreground">{claim.name}</p>
                            <p className="truncate text-[11px] font-light text-mizume-primary-foreground">{claim.email} · {claim.created_at}</p>
                            <ClaimStatusBadge status={claim.status} expired={claim.expired} DATA={DATA} />
                            <ClaimTargets claim={claim} DATA={DATA} />
                        </div>
                        <ClaimView claim={claim} DATA={DATA} />
                    </li>
                ))}
            </ul>
        </div>
    )
}
