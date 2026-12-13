/**
 * @fileoverview Aviso de posible duplicado al crear una ficha (obra, autor)
 */

import InputError from "@/components/input-error"
import { Checkbox, CheckboxIndicator } from "@/components/animate-ui/primitives/radix/checkbox"
import { useLangStore } from "@/store/lang-store"
import { TriangleAlert } from "lucide-react"
import { Control, FieldValues, Path, useController } from "react-hook-form"

const TEXT = {
    es: { title: "Posible duplicado", confirm: "La he comprobado: no es la misma ficha." },
    en: { title: "Possible duplicate", confirm: "I have checked it: it is not the same entry." },
}

interface ConfirmDuplicateProps<T extends FieldValues, TOut extends FieldValues> {
    /** El schema debe tener confirm_duplicate */
    control: Control<T, unknown, TOut>
}

/**
 * No se pinta nada hasta que el servidor (WarnsAboutDuplicates) devuelve el error `confirm_duplicate`,
 * que nombra las fichas parecidas. Al marcar la casilla y volver a enviar, la ficha se crea.
 */
export default function ConfirmDuplicate<T extends FieldValues, TOut extends FieldValues = T>({ control }: ConfirmDuplicateProps<T, TOut>) {
    const T = TEXT[useLangStore((l) => l.lang)]
    const { field, fieldState } = useController({ control, name: 'confirm_duplicate' as Path<T> })

    const checked = field.value === true

    if (!fieldState.error && !checked) return null

    return (
        <section role="alert" className="mt-6 flex w-full flex-col gap-3 rounded-xl border-2 border-btn-warning bg-mizume-primary p-4 text-mizume-primary-foreground">
            <h3 className="flex items-center gap-2 font-bold">
                <TriangleAlert className="size-5 shrink-0" aria-hidden="true" />
                {T.title}
            </h3>
            <InputError message={fieldState.error?.message} className="text-current dark:text-current" />
            <div className="flex items-center gap-3">
                <Checkbox
                    id="confirm-duplicate"
                    ref={field.ref}
                    checked={checked}
                    onCheckedChange={(value) => field.onChange(value === true)}
                    onBlur={field.onBlur}
                    className="flex size-5 shrink-0 cursor-pointer items-center justify-center rounded-sm border-2 border-current focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                >
                    <CheckboxIndicator className="size-3.5" />
                </Checkbox>
                <label htmlFor="confirm-duplicate" className="cursor-pointer text-sm">{T.confirm}</label>
            </div>
        </section>
    )
}
