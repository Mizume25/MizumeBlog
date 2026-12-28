/**
 * @fileoverview Solicitudes de editor: tarjeta de la pestaña del backoffice, con su resolución
 */

import { Check, X } from "lucide-react"
import type { EDITOR_REQUEST_TYPE } from "@/constants/editor-request-constants"
import useEditorRequestResolve from "@/hooks/custom/forms/use-editor-request-resolve"
import type { EditorRequestRecord } from "@/types/custom/editor-request-types"

const STATUS_CSS: Record<EditorRequestRecord["status"], string> = {
    pending: "bg-btn-warning text-btn-warning-foreground",
    accepted: "bg-btn-success text-btn-success-foreground",
    rejected: "bg-btn-danger text-btn-danger-foreground",
}

const RESOLVE_BTN = "min-h-control-lg rounded-md flex cursor-pointer items-center justify-center gap-2 font-bold hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50"

interface EditorRequestCardProps {
    request: EditorRequestRecord,
    replyMax: number,
    DATA: EDITOR_REQUEST_TYPE,
}

/** Quién lo pide y su mensaje; pendiente → respuesta y botones, resuelta → quién, cuándo y qué se respondió */
export const EditorRequestCard = ({ request, replyMax, DATA }: EditorRequestCardProps) => {
    const T = DATA.backoffice
    const { user } = request

    const facts: [string, string | number][] = [
        [DATA.sentAt, request.created_at],
        [T.since, user.since ?? "—"],
        [T.comments, user.comments_count],
        [T.strikes, user.strikes_count],
    ]

    return (
        <li className="flex min-w-0 flex-col gap-3 rounded-2xl border border-border bg-mizume-primary p-5 text-mizume-primary-foreground">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="min-w-0">
                    <h2 className="font-bold break-words">{user.name}</h2>
                    <p className="text-sm break-all">{user.email}</p>
                </div>
                <span className={`rounded-full px-3 py-1 text-xs font-bold ${STATUS_CSS[request.status]}`}>{T.status[request.status]}</span>
            </div>

            <dl className="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                {facts.map(([label, value]) => (
                    <div key={label} className="flex gap-1"><dt>{label}:</dt><dd className="font-bold">{value}</dd></div>
                ))}
            </dl>

            <p className="rounded-xl bg-mizume-fourthary p-3 text-mizume-fourthary-foreground whitespace-pre-line break-words">{request.message}</p>

            {request.status === "pending"
                ? <ResolveForm id={request.id} replyMax={replyMax} DATA={DATA} />
                : (
                    <div className="text-sm">
                        <p>{T.resolvedBy} <strong>{request.reviewer ?? "—"}</strong> · {request.reviewed_at}</p>
                        {request.reply && <p className="mt-1 whitespace-pre-line break-words">{T.reply}: {request.reply}</p>}
                    </div>
                )}
        </li>
    )
}

const ResolveForm = ({ id, replyMax, DATA }: { id: number, replyMax: number, DATA: EDITOR_REQUEST_TYPE }) => {
    const T = DATA.backoffice
    const { reply, setReply, error, processing, resolve } = useEditorRequestResolve(id)
    const field = `reply-${id}`

    return (
        <div className="mt-auto flex flex-col gap-2">
            <label htmlFor={field} className="text-sm font-semibold">
                {T.reply} <span className="text-xs font-normal">({T.replyHint})</span>
            </label>
            <textarea
                id={field}
                value={reply}
                onChange={(e) => setReply(e.target.value)}
                maxLength={replyMax}
                rows={3}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? `${field}-error` : undefined}
                className="w-full rounded-md bg-input p-3 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
            />
            {error && <p id={`${field}-error`} role="alert" className="text-sm font-semibold text-destructive">{error}</p>}
            <div className="grid grid-cols-2 gap-3">
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => resolve(true, { ...T.confirmAccept, ok: T.accept, cancel: T.cancel })}
                    className={`${RESOLVE_BTN} bg-btn-success text-btn-success-foreground`}
                >
                    <Check aria-hidden className="size-icon-lg" />{T.accept}
                </button>
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => resolve(false, { ...T.confirmReject, ok: T.reject, cancel: T.cancel })}
                    className={`${RESOLVE_BTN} bg-btn-danger text-btn-danger-foreground`}
                >
                    <X aria-hidden className="size-icon-lg" />{T.reject}
                </button>
            </div>
        </div>
    )
}
