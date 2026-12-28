/**
 * @fileoverview Checkbox de condiciones de los formularios (post, work, author, tag, imagen)
 */

import RequiredMark from "@/components/required-mark";
import InputError from "@/components/input-error";
import AppCheckbox from "@/components/app-checkbox";
import type { ConsentTerm } from "@/hooks/custom/forms/use-consent-terms";
import { cn } from "@/lib/utils";
import { useLangStore } from "@/store/lang-store";
import { Control, FieldValues, Path, useController } from "react-hook-form";

const TEXT = {
    es: {
        title: "Condiciones",
        intro: "Lee y marca cada una para poder enviar el formulario.",
        all: "Marcar todas",
        none: "Desmarcar todas",
    },
    en: {
        title: "Terms",
        intro: "Read and tick each one to submit the form.",
        all: "Tick all",
        none: "Untick all",
    },
}

/** "Título. Resto del texto" → el título se pinta en negrita. Sin título, todo es texto */
const HEADING = /^([^.]{3,60}\.)\s+([\s\S]*)$/

interface ConsentTermsProps<T extends FieldValues, TOut extends FieldValues> {
    /** useConsentTerms().terms: vacío = ya aceptadas, no se pinta nada */
    terms: ConsentTerm[]
    /** control de useForm<Input, unknown, Output>: el schema debe tener accept_terms */
    control: Control<T, unknown, TOut>
    className?: string
}

/**
 * Un checkbox por término. El campo `accept_terms` guarda los ids marcados;
 * withConsent exige que estén todos y el FormRequest lo vuelve a comprobar.
 * Va debajo de la guía y la ayuda, encima de los botones.
 */
export default function ConsentTerms<T extends FieldValues, TOut extends FieldValues = T>({ terms, control, className }: ConsentTermsProps<T, TOut>) {
    const lang = useLangStore((l) => l.lang)

    const { field, fieldState } = useController({ control, name: 'accept_terms' as Path<T> })

    if (terms.length === 0) return null

    const checked: number[] = field.value ?? []
    const invalid = fieldState.error !== undefined

    const toggle = (id: number, on: boolean) => {
        const rest = checked.filter((value) => value !== id)
        field.onChange(on ? [...rest, id] : rest)
    }

    const complete = terms.every((term) => checked.includes(term.id))

    return (
        <fieldset className={cn("mt-6 w-full flex flex-col gap-3 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl", className)}>
            <legend className="sr-only">{TEXT[lang].title}</legend>
            <div className="flex flex-row flex-wrap items-center justify-between gap-3">
                <div className="flex flex-col gap-1" aria-hidden="true">
                    <h3 className="flex items-center gap-1 font-bold">{TEXT[lang].title}<RequiredMark /></h3>
                    <p className="text-xs opacity-70">{TEXT[lang].intro}</p>
                </div>
                {terms.length > 1 && (
                    <button
                        type="button"
                        onClick={() => field.onChange(complete ? [] : terms.map((term) => term.id))}
                        className="min-h-control-sm inline-flex items-center justify-center cursor-pointer rounded-md bg-mizume-fourthary px-3 text-sm font-bold text-mizume-fourthary-foreground transition-colors hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                    >
                        {complete ? TEXT[lang].none : TEXT[lang].all}
                    </button>
                )}
            </div>

            {terms.map((term) => {
                const [, heading, body] = term.body.match(HEADING) ?? [null, null, term.body]
                const id = `consent-term-${term.id}`

                return (
                    <div key={term.id} className="flex flex-row items-start gap-3 rounded-lg border border-white/15 p-3">
                        <AppCheckbox
                            id={id}
                            ref={field.ref}
                            checked={checked.includes(term.id)}
                            onChange={(on) => toggle(term.id, on)}
                            onBlur={field.onBlur}
                            aria-required
                            aria-invalid={invalid}
                            className={cn("mt-1", invalid && !checked.includes(term.id) && "border-btn-danger")}
                        />
                        <label htmlFor={id} className="text-sm leading-relaxed text-justify cursor-pointer">
                            {heading && <strong className="font-bold">{heading} </strong>}
                            {body}
                        </label>
                    </div>
                )
            })}

            <InputError message={fieldState.error?.message} />
        </fieldset>
    )
}
