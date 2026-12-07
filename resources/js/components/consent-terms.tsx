/**
 * @fileoverview Checkbox de condiciones de los formularios (post, work, author, tag, imagen)
 */

import InputError from "@/components/input-error";
import { Checkbox, CheckboxIndicator } from "@/components/animate-ui/primitives/radix/checkbox";
import type { ConsentTerm } from "@/hooks/custom/forms/use-consent-terms";
import { cn } from "@/lib/utils";
import { useLangStore } from "@/store/lang-store";
import { Control, FieldValues, Path, useController } from "react-hook-form";

const TEXT = {
    es: {
        title: "Condiciones",
        intro: "Lee y marca cada una para poder enviar el formulario.",
    },
    en: {
        title: "Terms",
        intro: "Read and tick each one to submit the form.",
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

    return (
        <fieldset className={cn("mt-6 w-full flex flex-col gap-3 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl", className)}>
            <legend className="sr-only">{TEXT[lang].title}</legend>
            <div className="flex flex-col gap-1" aria-hidden="true">
                <h3 className="font-bold">{TEXT[lang].title}</h3>
                <p className="text-xs opacity-70">{TEXT[lang].intro}</p>
            </div>

            {terms.map((term) => {
                const [, heading, body] = term.body.match(HEADING) ?? [null, null, term.body]
                const id = `consent-term-${term.id}`

                return (
                    <div key={term.id} className="flex flex-row items-start gap-3 rounded-lg border border-white/15 p-3">
                        <Checkbox
                            id={id}
                            ref={field.ref}
                            checked={checked.includes(term.id)}
                            onCheckedChange={(value) => toggle(term.id, value === true)}
                            onBlur={field.onBlur}
                            aria-invalid={invalid}
                            className={cn(
                                "mt-1 size-5 shrink-0 flex items-center justify-center rounded-sm border-2 border-current cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus",
                                invalid && !checked.includes(term.id) && "border-btn-danger",
                            )}
                        >
                            <CheckboxIndicator className="size-3.5" />
                        </Checkbox>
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
