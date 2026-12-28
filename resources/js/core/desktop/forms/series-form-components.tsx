/**
 * @fileoverview Campos del formulario de series: el universo y cada serie con su carátula y sus obras
 */

import FormField from "@/components/form-label"
import InputError from "@/components/input-error"
import { DATA_SERIES_TYPE } from "@/constants/series-constants"
import { WorksPicker } from "@/core/desktop/forms/works-picker"
import useWorkForm from "@/hooks/custom/forms/use-works-form"
import { IMAGE_TYPES } from "@/lib/schema-messages"
import { Lang } from "@/store/lang-store"
import { SeriesInput, SeriesOutput } from "@/types/schemas"
import { WorkLocal } from "@/types/definitions"
import { Globe, ImageIcon, Library, Undo2, X } from "lucide-react"
import { Control, FieldErrors, useController, UseFormRegister } from "react-hook-form"

type Text = DATA_SERIES_TYPE["form"]

const CARD = "flex flex-col gap-4 rounded-2xl border-2 border-mizume-secondary bg-mizume-primary p-4 text-mizume-primary-foreground sm:p-5"
const LABEL = "flex flex-row items-center gap-2 border-b-2 text-title-section font-bold italic text-mizume-primary-foreground"
const RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

interface FieldsProps {
    control: Control<SeriesInput, unknown, SeriesOutput>
    register: UseFormRegister<SeriesInput>
    errors: FieldErrors<SeriesInput>
    /** Carátula guardada */
    coverUrl: string | null
}

interface SeriesUniverseFieldsProps extends FieldsProps {
    T: Text
    /** Con nombre de universo: se puede poner su carátula */
    visible: boolean
    /** Con varias series, el universo es obligatorio */
    required: boolean
}

export const SeriesUniverseFields = ({ T, control, register, errors, visible, required, coverUrl }: SeriesUniverseFieldsProps) => (
    <section aria-label={T.universe} className={`${CARD} sm:flex-row`}>
        {visible && <SeriesCoverField T={T} name="universe_cover" control={control} coverUrl={coverUrl} />}
        <FormField
            type="input"
            id="universe"
            maxLength={150}
            autoComplete="off"
            label={T.universeName}
            mark={required ? "required" : undefined}
            icon={Globe}
            placeholder="Nasuverso"
            className="flex min-w-0 flex-1 flex-col gap-2"
            labelClass={LABEL}
            {...register("universe")}
            error={errors.universe?.message}
        />
    </section>
)

interface SeriesItemFieldsProps extends FieldsProps {
    DATA: DATA_SERIES_TYPE
    lang: Lang
    index: number
    works: WorkLocal[]
    /** Otra serie en la que ya está la obra */
    seriesName: (work: WorkLocal) => string | null
    /** Sin él no se puede quitar: es la única */
    onRemove?: () => void
}

export const SeriesItemFields = ({ DATA, lang, index, control, register, errors, coverUrl, works, seriesName, onRemove }: SeriesItemFieldsProps) => {
    const T = DATA.form
    const { field, fieldState } = useController({ control, name: `series.${index}.works` })

    return (
        <section aria-label={`${T.series} ${index + 1}`} className={CARD}>
            <div className="flex flex-col gap-4 sm:flex-row">
                <SeriesCoverField T={T} name={`series.${index}.cover`} control={control} coverUrl={coverUrl} />
                <div className="flex min-w-0 flex-1 flex-col gap-4">
                    <FormField
                        type="input"
                        id={`series-${index}`}
                        maxLength={150}
                        autoComplete="off"
                        label={T.name}
                        mark="required"
                        icon={Library}
                        placeholder="Sakura no Series"
                        className="flex flex-col gap-2"
                        labelClass={LABEL}
                        {...register(`series.${index}.name`)}
                        error={errors.series?.[index]?.name?.message}
                    />
                    {onRemove && (
                        <button type="button" onClick={onRemove} className={`min-h-control-sm flex cursor-pointer items-center gap-2 self-start rounded-md bg-btn-danger px-3 text-sm font-bold text-btn-danger-foreground transition-colors hover-tint ${RING}`}>
                            <X className="size-icon" aria-hidden="true" /> {T.remove}
                        </button>
                    )}
                </div>
            </div>

            <WorksPicker
                label={T.works}
                T={DATA.picker}
                lang={lang}
                works={works}
                value={field.value}
                onChange={field.onChange}
                error={fieldState.error?.message}
                note={(work) => {
                    const name = seriesName(work)
                    return name ? DATA.picker.inSeries(name) : null
                }}
                className="border-0 p-0"
            />
        </section>
    )
}

interface SeriesCoverFieldProps {
    T: Text
    name: "universe_cover" | `series.${number}.cover`
    control: Control<SeriesInput, unknown, SeriesOutput>
    coverUrl: string | null
}

/** Carátula opcional. El recuadro entero es el <label> del input file, que sigue siendo accesible con teclado */
const SeriesCoverField = ({ T, name, control, coverUrl }: SeriesCoverFieldProps) => {
    const { field, fieldState } = useController({ control, name })
    const files = field.value as FileList | undefined
    const { coverPreview } = useWorkForm(files, coverUrl)

    return (
        <div className="flex w-32 shrink-0 flex-col gap-2 self-center sm:self-start">
            <label className="relative flex aspect-2/3 w-full cursor-pointer flex-col items-center justify-center gap-1 overflow-hidden rounded-xl border-2 border-dashed border-current/40 text-center text-sm transition-colors hover-tint focus-within:ring-2 focus-within:ring-input-focus">
                {coverPreview ? (
                    <img src={coverPreview} alt={T.cover} className="absolute inset-0 h-full w-full object-cover" />
                ) : (
                    <>
                        <ImageIcon className="size-6" aria-hidden="true" />
                        <span className="font-bold">{T.cover}</span>
                        <span className="opacity-85">{T.coverHint}</span>
                    </>
                )}
                <input
                    type="file"
                    accept={IMAGE_TYPES.join(",")}
                    className="sr-only"
                    ref={field.ref}
                    onBlur={field.onBlur}
                    onChange={(e) => e.target.files?.length && field.onChange(e.target.files)}
                />
            </label>
            {files?.length ? (
                <button type="button" onClick={() => field.onChange(undefined)} aria-label={T.coverClear} title={T.coverClear} className={`flex cursor-pointer items-center justify-center rounded-md bg-mizume-fourthary p-1.5 text-mizume-fourthary-foreground hover-tint ${RING}`}>
                    <Undo2 className="size-icon" aria-hidden="true" />
                </button>
            ) : null}
            <InputError message={fieldState.error?.message} />
        </div>
    )
}
