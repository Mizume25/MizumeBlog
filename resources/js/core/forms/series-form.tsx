/**
 * @fileoverview Formulario de series, compartido por crear y editar.
 *
 * Sin nombre de universo hay una sola serie con sus obras. Al escribirlo, se pueden añadir más series:
 * todas quedan dentro del universo (SeriesService).
 */

import { Button } from "@/components/animate-ui/components/buttons/button"
import ConsentTerms from "@/components/consent-terms"
import HelpForms from "@/components/help-forms"
import InputError from "@/components/input-error"
import SearchSelect from "@/components/search-select"
import { DATA_SERIES_TYPE } from "@/constants/series-constants"
import { SeriesItemFields, SeriesUniverseFields } from "@/core/desktop/forms/series-form-components"
import { StatusBadge } from "@/core/forms/work-form"
import useConsentTerms from "@/hooks/custom/forms/use-consent-terms"
import { Lang } from "@/store/lang-store"
import { SeriesInput, SeriesOutput, SeriesSchema } from "@/types/schemas"
import { SeriesEditRecord } from "@/types/custom/series-types"
import { SeriesOption, WorkLocal } from "@/types/definitions"
import { Plus } from "lucide-react"
import { forwardRef, useImperativeHandle, useMemo } from "react"
import { SubmitHandler, useFieldArray, useForm } from "react-hook-form"

/** Igual que Series::MAX_SERIES */
const MAX_SERIES = 20

interface SeriesFormProps {
    DATA: DATA_SERIES_TYPE
    lang: Lang
    works: WorkLocal[]
    options: SeriesOption[]
    /** Solo al editar */
    record?: SeriesEditRecord
    head: string
    submitLabel: string
    onSubmit: SubmitHandler<SeriesOutput>
    processing?: boolean
    deleteLabel?: string
    onDelete?: () => void
}

/** Acciones que el formulario expone a la página (vía ref) */
export interface SeriesFormHandler {
    /** Tras guardar: se queda con lo que hay en el servidor, con los ids de las series nuevas */
    reload: (record?: SeriesEditRecord) => void
    /** Pinta en cada campo los errores del FormRequest de Laravel */
    setServerErrors: (errors: Record<string, string>) => void
}

const emptyItem = (): SeriesInput["series"][number] => ({ name: "", works: [] })

const toValues = (record?: SeriesEditRecord): SeriesInput => ({
    universe: record?.universe?.name ?? "",
    universe_cover: undefined,
    series: record?.series.map(({ id, name, works }) => ({ id, name, works, cover: undefined })) ?? [emptyItem()],
})

const SeriesForm = forwardRef<SeriesFormHandler, SeriesFormProps>(({ DATA, lang, works, options, record, head, submitLabel, onSubmit, processing = false, deleteLabel, onDelete }, ref) => {
    const T = DATA.form

    // Condiciones de la comunidad: solo si aún no ha aceptado la versión vigente
    const { terms, resolver } = useConsentTerms(SeriesSchema)

    const { control, register, handleSubmit, reset, setError, watch, formState: { errors } } = useForm<SeriesInput, unknown, SeriesOutput>({
        resolver,
        defaultValues: toValues(record),
    })

    // keyName: «id» es el de la serie, no el interno de useFieldArray
    const { fields, append, remove } = useFieldArray({ control, name: "series", keyName: "key" })

    const items = watch("series")
    const hasUniverse = Boolean(watch("universe")?.trim())
    const names = useMemo(() => new Map(options.map((o) => [o.id, o.name])), [options])
    const covers = useMemo(() => new Map(record?.series.map((s) => [s.id, s.cover_url])), [record])

    // Series sueltas que aún no están en el formulario: las de otro universo no se pueden mover aquí
    const loose = options.filter((o) => o.parent === null && !items.some((item) => item.id === o.id))
    const full = fields.length >= MAX_SERIES

    useImperativeHandle(ref, () => ({
        reload: (saved) => reset(toValues(saved)),
        setServerErrors: (serverErrors) => Object.entries(serverErrors).forEach(([key, message], i) => {
            // series.0.works.2 → series.0.works; el resto ya coincide con el nombre del campo
            const field = key.replace(/(\.works)\.\d+$/, "$1") as keyof SeriesInput
            setError(field, { type: "server", message }, { shouldFocus: i === 0 })
        }),
    }), [reset, setError])

    const addExisting = (id: number | null) => {
        const option = loose.find((o) => o.id === id)
        if (!option) return

        // Ocupa el hueco vacío en vez de dejarlo sin rellenar
        const blank = items.findIndex((i) => !i.id && !i.name.trim() && !i.works.length)
        if (blank >= 0) remove(blank)

        append({ id: option.id, name: option.name, works: works.filter((w) => w.series_id === option.id).map((w) => w.id) })
    }

    return (
        <div className="mx-auto h-full w-full max-w-7xl rounded-lg border border-border/50 bg-secondary p-4 text-secondary-foreground shadow-lg sm:p-8">
            <form onSubmit={handleSubmit(onSubmit)} className="flex flex-col gap-6" noValidate>
                <div className="mb-4 flex w-full flex-row flex-wrap items-center justify-between gap-4">
                    <h2 className="form_title min-w-0 break-words">{head}</h2>
                    {record && <StatusBadge lang={lang} status={record.status} />}
                </div>

                <SeriesUniverseFields T={T} control={control} register={register} errors={errors} visible={hasUniverse} coverUrl={record?.universe?.cover_url ?? null} />

                {fields.map((field, index) => {
                    const id = items[index]?.id
                    const others = new Set(items.flatMap((item, i) => (i === index ? [] : item.works)))

                    return (
                        <SeriesItemFields
                            key={field.key}
                            DATA={DATA}
                            lang={lang}
                            index={index}
                            control={control}
                            register={register}
                            errors={errors}
                            coverUrl={(id && covers.get(id)) || null}
                            // Una obra va en una sola serie: las elegidas en las demás no se ofrecen
                            works={works.filter((work) => !others.has(work.id))}
                            seriesName={(work) => (work.series_id && work.series_id !== id ? names.get(work.series_id) ?? null : null)}
                            onRemove={fields.length > 1 ? () => remove(index) : undefined}
                        />
                    )
                })}

                <InputError message={errors.series?.root?.message ?? errors.series?.message} />

                {hasUniverse && !full && (
                    <div className="flex flex-col gap-4 rounded-2xl border-2 border-dashed border-current/30 p-4 sm:flex-row sm:items-end">
                        <button
                            type="button"
                            onClick={() => append(emptyItem())}
                            className="flex h-10 cursor-pointer items-center justify-center gap-2 rounded-md bg-mizume-fourthary px-4 text-sm font-bold text-mizume-fourthary-foreground transition-opacity hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                        >
                            <Plus className="size-4" aria-hidden="true" /> {T.add}
                        </button>
                        {loose.length > 0 && (
                            <SearchSelect label={T.addExisting} labelClass="text-sm font-bold" options={loose.map(({ id, name }) => ({ id, name }))} value={null} onChange={addExisting} TEXT={DATA.existing} className="flex-1" />
                        )}
                    </div>
                )}

                <HelpForms className="rounded-2xl bg-mizume-primary p-4 text-mizume-primary-foreground" lang={lang} helpText={DATA.help} notes={DATA.notes} policies={["series"]} />

                <ConsentTerms terms={terms} control={control} />

                <div className="flex flex-col items-end justify-center gap-4 p-3">
                    <Button
                        type="submit"
                        disabled={processing}
                        aria-busy={processing}
                        className="cursor-pointer rounded-md bg-mizume-tertiary px-6 py-2 font-bold text-mizume-tertiary-foreground transition-opacity hover:bg-mizume-tertiary/85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                    >
                        {processing ? T.processing : submitLabel}
                    </Button>
                    {deleteLabel !== undefined && (
                        <Button
                            type="button"
                            onClick={onDelete}
                            disabled={processing}
                            className="cursor-pointer rounded-md bg-btn-danger px-6 py-2 font-bold text-btn-danger-foreground transition-opacity hover:bg-btn-danger/85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                        >
                            {deleteLabel}
                        </Button>
                    )}
                </div>
            </form>
        </div>
    )
})

SeriesForm.displayName = "SeriesForm"

export default SeriesForm
