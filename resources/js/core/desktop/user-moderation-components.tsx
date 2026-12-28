/**
 * @fileoverview Diálogos de la tabla de usuarios del backoffice: banear y borrar una cuenta
 */
import RequiredMark from "@/components/required-mark"
import InputError from "@/components/input-error"
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog"
import { BAN_DAYS, BAN_REASON_MAX, type MODERATION_DATA_TYPE } from "@/constants/moderation-constants"
import type useUserModeration from "@/hooks/custom/use-user-moderation"
import type { BackofficeUser } from "@/types/custom/backoffice-types"
import { useId } from "react"

export const FIELD = "w-full rounded-md bg-input px-3 py-2 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:opacity-60"
export const DIALOG_BTN = "min-h-control-sm rounded-md flex items-center justify-center gap-2 border-2 border-black px-4 text-sm font-bold shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] transition-transform enabled:cursor-pointer enabled:hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:opacity-40 disabled:shadow-none"

interface ModerationDialogProps {
    user: BackofficeUser,
    TEXT: MODERATION_DATA_TYPE,
    moderation: ReturnType<typeof useUserModeration>,
}

/** Motivo y duración. Con el permanente dice qué contenido se pierde y cuándo */
export const UserBanDialog = ({ user, TEXT, moderation }: ModerationDialogProps) => {
    const uid = useId()
    const T = TEXT.ban
    const { reason, setReason, days, setDays, errors, processing } = moderation

    return (
        <Dialog open={moderation.dialog === "ban"} onOpenChange={(open) => { if (!open) moderation.close() }}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{T.title(user.name)}</DialogTitle>
                    <DialogDescription>{T.description}</DialogDescription>
                </DialogHeader>

                <form onSubmit={(e) => { e.preventDefault(); moderation.submitBan() }} className="flex flex-col gap-4" noValidate>
                    <div className="flex flex-col gap-1">
                        <label htmlFor={`${uid}-reason`} className="text-sm font-bold">{T.reason} <RequiredMark /></label>
                        <textarea
                            id={`${uid}-reason`}
                            value={reason}
                            onChange={(e) => setReason(e.target.value)}
                            maxLength={BAN_REASON_MAX}
                            rows={3}
                            required
                            aria-invalid={Boolean(errors.reason)}
                            className={FIELD}
                        />
                        <InputError message={errors.reason} />
                    </div>

                    <fieldset className="flex flex-col gap-2">
                        <legend className="mb-1 text-sm font-bold">{T.duration}</legend>
                        {BAN_DAYS.map((option) => (
                            <label key={String(option)} className="flex w-fit cursor-pointer items-center gap-2 text-sm">
                                <input
                                    type="radio"
                                    name={`${uid}-days`}
                                    checked={days === option}
                                    onChange={() => setDays(option)}
                                    className="size-4 shrink-0 cursor-pointer"
                                />
                                {T.days(option)}
                            </label>
                        ))}
                        <InputError message={errors.days} />
                    </fieldset>

                    <p role="status" className="rounded-md border border-border p-3 text-sm">
                        {days === null ? T.permanent(user.erasable_posts_count, user.comments_count) : T.temporary}
                    </p>

                    <InputError message={errors.user} />

                    <div className="flex flex-wrap justify-end gap-2">
                        <button type="button" onClick={moderation.close} disabled={processing} className={`${DIALOG_BTN} bg-secondary text-secondary-foreground`}>
                            {TEXT.cancel}
                        </button>
                        <button type="submit" disabled={processing || reason.trim() === ""} className={`${DIALOG_BTN} bg-btn-danger text-btn-danger-foreground`}>
                            {processing ? T.saving : T.submit}
                        </button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    )
}

/** Se confirma escribiendo el correo del usuario: el servidor también lo comprueba */
export const UserDeleteDialog = ({ user, TEXT, moderation }: ModerationDialogProps) => {
    const uid = useId()
    const T = TEXT.deleteAccount
    const { email, setEmail, errors, processing } = moderation
    const matches = email.trim().toLowerCase() === user.email.toLowerCase()

    return (
        <Dialog open={moderation.dialog === "delete"} onOpenChange={(open) => { if (!open) moderation.close() }}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{T.title(user.name)}</DialogTitle>
                    <DialogDescription>{T.description(user.erasable_posts_count, user.comments_count)}</DialogDescription>
                </DialogHeader>

                <form onSubmit={(e) => { e.preventDefault(); moderation.submitDelete() }} className="flex flex-col gap-4" noValidate>
                    <p className="rounded-md border border-border p-3 text-sm">{T.note}</p>

                    <div className="flex flex-col gap-1">
                        <label htmlFor={`${uid}-email`} className="break-words text-sm font-bold">{T.email(user.email)}</label>
                        <input
                            id={`${uid}-email`}
                            type="email"
                            autoComplete="off"
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            aria-invalid={Boolean(errors.email)}
                            className={FIELD}
                        />
                        <InputError message={errors.email} />
                    </div>

                    <InputError message={errors.user} />

                    <div className="flex flex-wrap justify-end gap-2">
                        <button type="button" onClick={moderation.close} disabled={processing} className={`${DIALOG_BTN} bg-secondary text-secondary-foreground`}>
                            {TEXT.cancel}
                        </button>
                        <button type="submit" disabled={processing || !matches} className={`${DIALOG_BTN} bg-btn-danger text-btn-danger-foreground`}>
                            {processing ? T.saving : T.submit}
                        </button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    )
}
