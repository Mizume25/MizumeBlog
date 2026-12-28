/**
 * @fileoverview Ficha de una claim del backoffice (panel/backoffice/claims/show): solo lectura + resolución
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { DATA_CLAIMS_TYPE } from "@/constants/claims-constants"
import { ClaimStatusBadge } from "@/core/desktop/claims-index-components"
import { MODERATION_DATA } from "@/constants/moderation-constants"
import usePostModeration from "@/hooks/custom/use-post-moderation"
import { useLangStore } from "@/store/lang-store"
import useClaimResolve from "@/hooks/custom/forms/use-claim-resolve"
import { ClaimMedia, ClaimPost, ClaimRecord, RemovedMedia } from "@/types/custom/claims-types"
import { Check, ExternalLink, Eye, EyeOff, Hourglass, ImageOff, Link2, X } from "lucide-react"
import { ReactNode } from "react"

export const CARD = "w-full flex flex-col gap-3 rounded-2xl bg-mizume-secondary p-5 text-mizume-secondary-foreground"
const TITLE = "text-title-block font-bold"
export const MUTED = "text-sm italic opacity-80"

interface SectionProps {
    title: string,
    children: ReactNode,
    className?: string,
}

export const Section = ({ title, children, className = "" }: SectionProps) => (
    <section className={`${CARD} ${className}`} aria-label={title}>
        <h2 className={TITLE}>{title}</h2>
        {children}
    </section>
)

/** Quién reclama, cuándo y su estado */
export const ClaimantCard = ({ claim, DATA }: { claim: ClaimRecord, DATA: DATA_CLAIMS_TYPE }) => {
    const TEXT = DATA.show

    return (
        <Section title={TEXT.claimant}>
            <div className="flex flex-wrap items-center gap-2">
                <p className="text-xl font-bold break-all">{claim.name}</p>
                <ClaimStatusBadge status={claim.status} expired={claim.expired} DATA={DATA} />
            </div>
            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                <dt className="font-semibold">Email</dt>
                <dd className="break-all"><a href={`mailto:${claim.email}`} className="underline underline-offset-2">{claim.email}</a></dd>
                <dt className="font-semibold">{TEXT.account}</dt>
                <dd>{claim.user ? claim.user.name : TEXT.noAccount}</dd>
                <dt className="font-semibold">{TEXT.emailVerified}</dt>
                <dd>{claim.email_verified_at ?? "—"}</dd>
                <dt className="font-semibold">{TEXT.received}</dt>
                <dd>{claim.created_at}</dd>
            </dl>
        </Section>
    )
}

/** Mensaje y enlaces de prueba (solo http/https, filtrados en el servidor) */
export const ClaimMessageCard = ({ claim, DATA }: { claim: ClaimRecord, DATA: DATA_CLAIMS_TYPE }) => {
    const TEXT = DATA.show

    return (
        <Section title={TEXT.message}>
            <p className="whitespace-pre-line break-words">{claim.message}</p>
            <h3 className="mt-2 font-bold">{TEXT.proofs}</h3>
            {claim.proofs.length === 0 ? <BlocTurtleMessage status="dead" text={TEXT.noProofs} className="p-2" size="sm" /> : (
                <ul className="flex flex-col gap-1">
                    {claim.proofs.map((url) => (
                        <li key={url}>
                            <a href={url} target="_blank" rel="noopener noreferrer nofollow" className="inline-flex items-center gap-2 break-all underline underline-offset-2">
                                <Link2 aria-hidden className="size-icon shrink-0" />{url}
                            </a>
                        </li>
                    ))}
                </ul>
            )}
        </Section>
    )
}

/** Textos que necesita PostRow: también los da la ficha de reportes */
export type PostRowText = Pick<DATA_CLAIMS_TYPE["show"], "ARTICLE_LABELS" | "by" | "unpublished" | "deleted" | "open" | "noUrl">

/** Retirar un artículo de obra o volver a mostrarlo. Las biografías son de la comunidad: se corrigen, no se retiran */
const PostModeration = ({ post }: { post: ClaimPost }) => {
    const TEXT = MODERATION_DATA[useLangStore((l) => l.lang)]
    const { processing, send } = usePostModeration(post.id)
    const withdrawn = post.hidden_reason === "moderation"

    if (post.article_type !== "work" || post.deleted) return null

    const label = withdrawn ? TEXT.post.republish : TEXT.post.withdraw
    const Icon = withdrawn ? Eye : EyeOff

    return (
        <button
            type="button"
            disabled={processing}
            aria-label={`${label}: ${post.title}`}
            onClick={() => send(withdrawn ? "republish" : "withdraw", {
                ...(withdrawn ? TEXT.post.confirmRepublish : TEXT.post.confirmWithdraw),
                ok: label,
                cancel: TEXT.cancel,
            })}
            className={`min-h-control-sm rounded-md inline-flex cursor-pointer items-center gap-1 px-3 text-sm font-bold hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50 ${withdrawn ? "bg-btn-success text-btn-success-foreground" : "bg-btn-warning text-btn-warning-foreground"}`}
        >
            <Icon aria-hidden className="size-icon" />{label}
        </button>
    )
}

export const PostRow = ({ post, DATA }: { post: ClaimPost, DATA: { show: PostRowText } }) => {
    const TEXT = DATA.show
    const { withdrawn } = MODERATION_DATA[useLangStore((l) => l.lang)].post

    return (
        <li className="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-mizume-primary p-3 text-mizume-primary-foreground">
            <div className="min-w-0">
                <p className="truncate font-semibold" title={post.title}>{post.title}</p>
                <p className="text-xs opacity-80">
                    {post.article_type && `${TEXT.ARTICLE_LABELS[post.article_type]}: `}{post.subject ?? "—"}
                    {post.owner && ` · ${TEXT.by} ${post.owner.name}`}
                    {post.hidden_reason === "moderation" ? ` · ${withdrawn}` : !post.published && ` · ${TEXT.unpublished}`}
                    {post.deleted && ` · ${TEXT.deleted}`}
                </p>
            </div>
            <div className="flex flex-wrap items-center gap-2">
                <PostModeration post={post} />
                {post.url ? (
                    <a href={post.url} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 min-h-control-sm rounded-md bg-mizume-tertiary px-3 text-sm font-bold text-mizume-tertiary-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus">
                        <ExternalLink aria-hidden className="size-icon" />{TEXT.open}
                    </a>
                ) : <span className={MUTED}>{TEXT.noUrl}</span>}
            </div>
        </li>
    )
}

export const ClaimPostsCard = ({ posts, DATA }: { posts: ClaimPost[], DATA: DATA_CLAIMS_TYPE }) => (
    <Section title={`${DATA.show.posts} (${posts.length})`}>
        {posts.length === 0 ? <BlocTurtleMessage status="dead" text={DATA.show.noPosts} className="p-2" size="sm" /> : (
            <ul className="flex flex-col gap-2">{posts.map((post) => <PostRow key={post.id} post={post} DATA={DATA} />)}</ul>
        )}
    </Section>
)

const LINK_BUTTON = "min-h-control-sm rounded-md inline-flex items-center gap-1 bg-mizume-tertiary px-3 text-sm font-bold text-mizume-tertiary-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/**
 * Qué se reclama: los posts (como antes), la obra con su portada (la portada va en «Imágenes»)
 * u otra página de la web. Debajo, la declaración de buena fe.
 */
export const ClaimTargetCard = ({ claim, DATA }: { claim: ClaimRecord, DATA: DATA_CLAIMS_TYPE }) => {
    const TEXT = DATA.show.target

    return (
        <>
            {claim.target === 'post' ? <ClaimPostsCard posts={claim.posts} DATA={DATA} /> : (
                <Section title={`${TEXT.title}: ${TEXT[claim.target]}`}>
                    {claim.target === 'work' && claim.work && (
                        <div className="flex flex-wrap items-center gap-3 rounded-xl bg-mizume-primary p-3 text-mizume-primary-foreground">
                            <span className="font-bold">{claim.work.title}</span>
                            {claim.work.deleted && <span className={MUTED}>{TEXT.deleted}</span>}
                            {claim.work.url && (
                                <a href={claim.work.url} target="_blank" rel="noopener noreferrer" className={LINK_BUTTON}>
                                    <ExternalLink aria-hidden className="size-icon" />{TEXT.open}
                                </a>
                            )}
                            {claim.work.edit_url && <a href={claim.work.edit_url} className={LINK_BUTTON}>{TEXT.edit}</a>}
                        </div>
                    )}
                    {claim.target === 'url' && claim.target_url && (
                        <a href={claim.target_url} target="_blank" rel="noopener noreferrer" className="break-all underline underline-offset-2 hover-tint">
                            {claim.target_url}
                        </a>
                    )}
                </Section>
            )}
            <p className="px-1 text-sm opacity-80">
                {claim.good_faith_at ? `${TEXT.good_faith}: ${claim.good_faith_at}` : TEXT.no_good_faith}
            </p>
        </>
    )
}

export const MediaTile = ({ media, DATA }: { media: ClaimMedia, DATA: { show: Pick<DATA_CLAIMS_TYPE["show"], "credit"> } }) => (
    <figure className="flex min-w-0 flex-col overflow-hidden rounded-xl border border-item-border/40 bg-mizume-fourthary text-mizume-fourthary-foreground">
        <a href={media.original_url} target="_blank" rel="noopener noreferrer" className="block aspect-[3/4] overflow-hidden bg-item">
            <img src={media.preview_url || media.original_url} alt={media.name} loading="lazy" className="h-full w-full object-cover" />
        </a>
        <figcaption className="flex flex-col gap-0.5 p-2 text-xs">
            <span className="truncate font-semibold" title={media.name}>{media.name}</span>
            <span className="capitalize opacity-80">{media.collection_name}</span>
            {media.credit && <span className="truncate opacity-80">{DATA.show.credit} {media.credit.artist}</span>}
        </figcaption>
    </figure>
)

interface RemovedMediaListProps {
    removed: RemovedMedia[],
    labels: { title: string, removedAt: string, credit: string },
}

/** Imágenes borradas después de reclamarlas / reportarlas: solo su copia (nombre, crédito, fecha) */
export const RemovedMediaList = ({ removed, labels }: RemovedMediaListProps) => removed.length === 0 ? null : (
    <div className="flex flex-col gap-2">
        <h3 className="font-bold">{labels.title} ({removed.length})</h3>
        <ul className="flex flex-col gap-1.5">
            {removed.map((m, i) => (
                <li key={i} className="flex items-start gap-2 rounded-xl bg-mizume-primary p-3 text-sm text-mizume-primary-foreground">
                    <ImageOff aria-hidden className="mt-0.5 size-icon shrink-0" />
                    <span className="min-w-0">
                        <span className="font-semibold break-all">{m.name ?? "—"}</span>
                        {m.collection_name && <span className="capitalize opacity-80"> · {m.collection_name}</span>}
                        {m.credit && <span className="opacity-80"> · {labels.credit} {m.credit.artist}</span>}
                        {m.deleted_at && <span className="block text-xs opacity-80">{labels.removedAt} {m.deleted_at}</span>}
                    </span>
                </li>
            ))}
        </ul>
    </div>
)

interface ClaimMediaCardProps {
    media: ClaimMedia[],
    removed: RemovedMedia[],
    DATA: DATA_CLAIMS_TYPE,
}

export const ClaimMediaCard = ({ media, removed, DATA }: ClaimMediaCardProps) => (
    <Section title={`${DATA.show.media} (${media.length + removed.length})`}>
        {media.length === 0 && removed.length === 0 && <BlocTurtleMessage status="dead" text={DATA.show.noMedia} className="p-2" size="sm" />}
        {media.length > 0 && (
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                {media.map((m) => <MediaTile key={m.id} media={m} DATA={DATA} />)}
            </div>
        )}
        <RemovedMediaList removed={removed} labels={{ title: DATA.show.removed, removedAt: DATA.show.removedAt, credit: DATA.show.credit }} />
    </Section>
)

interface ResolutionCardProps {
    claim: ClaimRecord,
    notesMax: number,
    DATA: DATA_CLAIMS_TYPE,
}

/**
 * Resolución según el estado:
 * - en revisión → notas + Aceptar / Rechazar (con confirmación)
 * - sin verificar → aviso (y si el enlace caducó)
 * - resuelta → quién, cuándo y sus notas (solo lectura: no se reabre)
 */
export const ClaimResolutionCard = ({ claim, notesMax, DATA }: ResolutionCardProps) => {
    const TEXT = DATA.show.resolution
    const { notes, setNotes, error, processing, resolve } = useClaimResolve(claim.id)

    if (claim.status === "pending_verification") {
        return (
            <Section title={TEXT.title} className="md:col-span-2">
                <p className="inline-flex items-start gap-2">
                    <Hourglass aria-hidden className="mt-0.5 size-icon-lg shrink-0" />
                    {claim.expired ? TEXT.pendingExpired : TEXT.pending}
                </p>
                {claim.verification_expires && <p className={MUTED}>{TEXT.expires}: {claim.verification_expires}</p>}
            </Section>
        )
    }

    if (!claim.reviewable) {
        return (
            <Section title={TEXT.title} className="md:col-span-2">
                <ClaimStatusBadge status={claim.status} DATA={DATA} />
                <p className="text-sm">{TEXT.reviewedBy} <strong>{claim.reviewer?.name ?? "—"}</strong> {TEXT.reviewedAt} {claim.reviewed_at ?? "—"}</p>
                <p className="whitespace-pre-line break-words">{claim.resolution_notes || <span className={MUTED}>{TEXT.noNotes}</span>}</p>
            </Section>
        )
    }

    const confirm = (c: { title: string, text: string }, ok: string) => ({ ...c, ok, cancel: TEXT.cancel })

    return (
        <Section title={TEXT.title} className="md:col-span-2">
            <p className={MUTED}>{TEXT.hint}</p>
            <label htmlFor="claim-notes" className="font-semibold">
                {TEXT.notes} <span className="text-xs font-normal opacity-80">({TEXT.notesHint})</span>
            </label>
            <textarea
                id="claim-notes"
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                maxLength={notesMax}
                rows={4}
                placeholder={TEXT.placeholder}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? "claim-notes-error" : undefined}
                className="min-h-28 w-full rounded-md bg-input p-3 text-input-foreground placeholder:text-input-placeholder outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
            />
            <div className="flex justify-between gap-2 text-xs">
                <span id="claim-notes-error" role="alert" className="font-semibold text-btn-danger">{error}</span>
                <span className="opacity-80">{notes.length}/{notesMax}</span>
            </div>
            <div className="grid grid-cols-2 gap-3">
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => resolve("approve", confirm(TEXT.confirmApprove, TEXT.approve))}
                    className="min-h-control-lg rounded-md flex cursor-pointer items-center justify-center gap-2 bg-btn-success font-bold text-btn-success-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <Check aria-hidden className="size-icon-lg" />{TEXT.approve}
                </button>
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => resolve("reject", confirm(TEXT.confirmReject, TEXT.reject))}
                    className="min-h-control-lg rounded-md flex cursor-pointer items-center justify-center gap-2 bg-btn-danger font-bold text-btn-danger-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <X aria-hidden className="size-icon-lg" />{TEXT.reject}
                </button>
            </div>
        </Section>
    )
}
