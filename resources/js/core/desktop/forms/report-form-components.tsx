/**
 * @fileoverview Componentes del formulario de reportes (works/show/reports)
 */

import FormField from "@/components/form-label"
import RequiredMark from "@/components/required-mark"
import InputError from "@/components/input-error"
import { REPORT_FORM_TYPE } from "@/constants/report-form-constants"
import { REPORT_REASON_TEXT, REPORT_REASONS } from "@/constants/reports-constants"
import { GalleryPicker } from "@/core/desktop/forms/gallery-picker"
import { cn } from "@/lib/utils"
import { Lang } from "@/store/lang-store"
import { CreateReportInput, CreateReportOutput } from "@/types"
import { ClaimMedia } from "@/types/custom/claims-types"
import { ReportFormProps, ReportFormState } from "@/types/custom/reports-types"
import { Link } from "@inertiajs/react"
import { Flag, ImageIcon, MessageSquare, ShieldCheck } from "lucide-react"
import { Control, FieldErrors, UseFormRegister, useController, useWatch } from "react-hook-form"

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const CARD_CLASS = "bg-mizume-primary text-mizume-primary-foreground w-full rounded-xl flex flex-col gap-4 p-4 md:p-6"
const CARD_TITLE = "font-bold text-title-section italic border-b-2 flex items-center gap-2"
const HINT_CLASS = "text-xs opacity-85"
const LINK_CLASS = cn("min-h-control-sm inline-flex items-center gap-1.5 rounded-md bg-mizume-fourthary px-3 text-sm font-bold text-mizume-fourthary-foreground transition-colors hover-tint", FOCUS_RING)

type ReportControl = Control<CreateReportInput, unknown, CreateReportOutput>

/** Motivo: tarjetas de radio con nombre y explicación de cada uno */
export const ReportReasonField = ({ DATA, lang, control }: { DATA: REPORT_FORM_TYPE, lang: Lang, control: ReportControl }) => {
    const { field, fieldState } = useController({ control, name: 'reason' })

    return (
        <fieldset className={CARD_CLASS}>
            <legend className="sr-only">{DATA.labels.reason} <RequiredMark note="required" /></legend>
            <h3 className={CARD_TITLE} aria-hidden="true">
                <Flag className="size-icon-lg" />
                {DATA.labels.reason}
                <RequiredMark />
            </h3>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                {REPORT_REASONS.map((reason) => {
                    const TEXT = REPORT_REASON_TEXT[lang][reason]
                    const checked = field.value === reason

                    return (
                        <label
                            key={reason}
                            className={cn(
                                "flex cursor-pointer items-start gap-3 rounded-lg border-2 p-3 transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-input-focus",
                                checked ? "border-mizume-fourthary bg-white/10" : "border-transparent bg-white/5 hover-tint",
                            )}
                        >
                            <input
                                type="radio"
                                name={field.name}
                                value={reason}
                                checked={checked}
                                onChange={() => field.onChange(reason)}
                                onBlur={field.onBlur}
                                className="mt-1 accent-mizume-fourthary"
                            />
                            <span className="flex flex-col gap-0.5">
                                <span className="font-bold">{TEXT.label}</span>
                                <span className={HINT_CLASS}>{TEXT.hint}</span>
                            </span>
                        </label>
                    )
                })}
            </div>
            <InputError message={fieldState.error?.message} />
        </fieldset>
    )
}

interface ReportMessageFieldProps {
    DATA: REPORT_FORM_TYPE
    limits: ReportFormProps["limits"]
    control: ReportControl
    register: UseFormRegister<CreateReportInput>
    errors: FieldErrors<CreateReportInput>
}

export const ReportMessageField = ({ DATA, limits, control, register, errors }: ReportMessageFieldProps) => {
    const length = (useWatch({ control, name: 'message' }) ?? '').trim().length

    return (
        <div className={CARD_CLASS}>
            <FormField
                type="textarea"
                id="report-message"
                label={DATA.labels.message}
                mark="required"
                icon={MessageSquare}
                rows={5}
                maxLength={limits.messageMax}
                placeholder={DATA.placeholder}
                aria-describedby="report-message-hint"
                className="flex flex-col gap-2"
                labelClass="font-bold flex flex-row items-center gap-2"
                {...register('message')}
                error={errors.message?.message}
            />
            <div id="report-message-hint" className="flex justify-end">
                <p className={cn(HINT_CLASS, "tabular-nums", length < limits.messageMin && "font-bold opacity-100")} aria-live="polite">
                    {length} / {limits.messageMin}–{limits.messageMax} {DATA.chars}
                </p>
            </div>
        </div>
    )
}

/** Imágenes de la galería (opcional). Sin galería no se pinta */
export const ReportMediaField = ({ DATA, media, control }: { DATA: REPORT_FORM_TYPE, media: ClaimMedia[], control: ReportControl }) => {
    const { field, fieldState } = useController({ control, name: 'media' })

    if (media.length === 0) return null

    return (
        <div className={CARD_CLASS}>
            <div className="flex flex-col gap-2">
                <h3 className={CARD_TITLE}>
                    <ImageIcon className="size-icon-lg" aria-hidden="true" />
                    {DATA.labels.media}
                </h3>
            </div>
            <GalleryPicker media={media} value={field.value ?? []} onChange={field.onChange} labels={DATA.media} />
            <InputError message={fieldState.error?.message} />
        </div>
    )
}

/** Cuando no se puede reportar: invitado, sin verificar, post propio o ya reportado */
export const ReportStateNotice = ({ DATA, state }: { DATA: REPORT_FORM_TYPE, state: Exclude<ReportFormState, "open"> }) => {
    const TEXT = DATA.states

    return (
        <div className={cn(CARD_CLASS, "items-start")} role="status">
            <p className="flex items-start gap-2">
                <ShieldCheck className="mt-0.5 size-icon-lg shrink-0" aria-hidden="true" />
                {state === "guest" ? TEXT.guest.text : state === "unverified" ? TEXT.unverified.text : TEXT[state]}
            </p>
            {state === "guest" && (
                <div className="flex flex-wrap gap-2">
                    <Link href={route("login")} className={LINK_CLASS}>{TEXT.guest.login}</Link>
                    <Link href={route("register")} className={LINK_CLASS}>{TEXT.guest.register}</Link>
                </div>
            )}
            {state === "unverified" && <Link href={route("verification.notice")} className={LINK_CLASS}>{TEXT.unverified.link}</Link>}
        </div>
    )
}

/** Diferencia con las reclamaciones: si el contenido es tuyo, el camino es otro */
export const ReportClaimNote = ({ DATA, postId }: { DATA: REPORT_FORM_TYPE, postId: number }) => (
    <p className="text-sm opacity-80">
        {DATA.claim.text}{" "}
        <Link href={route("claims.create", { post: postId })} className="font-bold underline underline-offset-2">{DATA.claim.link}</Link>
    </p>
)
