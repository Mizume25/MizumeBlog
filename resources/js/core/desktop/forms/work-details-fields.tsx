/**
 * @fileoverview Detalles según el medio y enlaces de la obra, dentro del formulario de works.
 * Las explicaciones van en el acordeón «Ayuda» (WORK_DETAILS.form.notes).
 */

import { AppSelectField } from "@/components/app-select"
import FormField from "@/components/form-label"
import InputError from "@/components/input-error"
import { DETAILS_BY_MEDIUM, detailLabel, MEDIUM_STATES, TEXT_DETAILS, WORK_DETAILS, WORK_LINKS } from "@/constants/work-details-constants"
import { Lang } from "@/store/lang-store"
import { CreateWorkInput, CreateWorkOutput } from "@/types"
import { Link2, ListPlus, Plus, Trash2 } from "lucide-react"
import { Control, FieldErrors, UseFormRegister, useFieldArray, useWatch } from "react-hook-form"

interface WorkDetailsFieldsProps {
    control: Control<CreateWorkInput, unknown, CreateWorkOutput>
    register: UseFormRegister<CreateWorkInput>
    errors: FieldErrors<CreateWorkInput>
    lang: Lang
}

const TITLE = "flex flex-row items-center gap-2 text-secondary font-bold"
const CARD = "w-full flex flex-col gap-3 bg-secondary-foreground p-4 md:p-6 rounded-md mt-3"
const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/** Los campos cambian con el medio elegido. */
export const WorkDetailsFields = ({ control, register, errors, lang }: WorkDetailsFieldsProps) => {
    const medium = useWatch({ control, name: 'medium' })
    const fields = DETAILS_BY_MEDIUM[medium] ?? []
    const T = WORK_DETAILS[lang]

    return (
        <fieldset className={CARD}>
            {/* float: un legend no se coloca con flex, y sin esto cortaría el borde de la tarjeta */}
            <legend className={`${TITLE} float-left`}><ListPlus className="size-icon-lg" aria-hidden="true" />{T.form.details}</legend>
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                {fields.map((field) => {
                    const base = {
                        label: detailLabel(field, medium, lang),
                        className: "flex min-w-0 flex-col gap-1",
                        labelClass: "text-secondary text-sm font-bold",
                    }

                    if (field === "state") {
                        return <AppSelectField key={field} {...base} control={control} name="details.state" shouldUnregister options={[{ value: "", label: T.form.no_state }, ...MEDIUM_STATES.map((value) => ({ value, label: T.states[value] }))]} />
                    }

                    const shared = {
                        ...base,
                        id: `details-${field}`,
                        // shouldUnregister: al cambiar de medio, el valor de un campo que ya no se ve no bloquea el envío
                        ...register(`details.${field}`, { shouldUnregister: true }),
                        error: errors.details?.[field]?.message,
                    }

                    return TEXT_DETAILS.includes(field)
                        ? <FormField key={field} type="input" {...shared} maxLength={100} />
                        : <FormField key={field} type="input" {...shared} inputMode="numeric" maxLength={5} />
                })}
            </div>
        </fieldset>
    )
}

/** Hasta 5 enlaces, con su nombre y su dirección https */
export const WorkLinksField = ({ control, register, errors, lang }: WorkDetailsFieldsProps) => {
    const { fields, append, remove } = useFieldArray({ control, name: 'links' })
    const T = WORK_DETAILS[lang].form

    return (
        <div className={CARD} role="group" aria-labelledby="work-links">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 id="work-links" className={TITLE}>
                    <Link2 className="size-icon-lg" aria-hidden="true" />
                    {T.links}
                    <span className="text-sm font-normal">{fields.length} / {WORK_LINKS.max}</span>
                </h3>
                <button
                    type="button"
                    onClick={() => append({ label: '', url: '' })}
                    disabled={fields.length >= WORK_LINKS.max}
                    className={`min-h-control inline-flex items-center gap-1 rounded-md bg-mizume-primary px-3 text-sm font-bold text-mizume-primary-foreground cursor-pointer disabled:cursor-not-allowed disabled:opacity-50 ${FOCUS_RING}`}
                >
                    <Plus className="size-icon" aria-hidden="true" />
                    {T.add}
                </button>
            </div>

            {fields.length > 0 && (
                <ul className="flex flex-col gap-3">
                    {fields.map((item, i) => (
                        <li key={item.id} className="flex flex-col gap-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <input
                                    aria-label={`${T.label} ${i + 1}`}
                                    placeholder="Wikipedia"
                                    maxLength={WORK_LINKS.label}
                                    aria-invalid={!!errors.links?.[i]?.label}
                                    className="h-control min-w-0 flex-1 basis-32 rounded-md bg-input px-3 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                                    {...register(`links.${i}.label` as const)}
                                />
                                <input
                                    aria-label={`${T.url} ${i + 1}`}
                                    type="url"
                                    inputMode="url"
                                    placeholder="https://es.wikipedia.org/wiki/…"
                                    maxLength={WORK_LINKS.url}
                                    aria-invalid={!!errors.links?.[i]?.url}
                                    className="h-control min-w-0 flex-[2] basis-48 rounded-md bg-input px-3 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                                    {...register(`links.${i}.url` as const)}
                                />
                                <button
                                    type="button"
                                    onClick={() => remove(i)}
                                    aria-label={`${T.remove} ${i + 1}`}
                                    title={T.remove}
                                    className={`flex size-control-sm shrink-0 items-center justify-center rounded-md bg-btn-danger text-btn-danger-foreground cursor-pointer hover-tint ${FOCUS_RING}`}
                                >
                                    <Trash2 className="size-icon" aria-hidden="true" />
                                </button>
                            </div>
                            <InputError message={errors.links?.[i]?.label?.message ?? errors.links?.[i]?.url?.message} />
                        </li>
                    ))}
                </ul>
            )}
            <InputError message={errors.links?.message ?? errors.links?.root?.message} />
        </div>
    )
}
