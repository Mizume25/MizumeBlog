/**
 * @fileoverview El select de toda la web. Controlado: con react-hook-form, AppSelectField.
 * Para listas largas que necesitan buscador está SearchSelect, con el mismo aspecto.
 */

import InputError from "@/components/input-error"
import RequiredMark from "@/components/required-mark"
import { cn } from "@/lib/utils"
import { Check, ChevronDown, type LucideIcon } from "lucide-react"
import { ReactNode, Ref, useState } from "react"
import { Button, ListBox, ListBoxItem, Popover, Select } from "react-aria-components"
import { Control, FieldPath, FieldValues, useController } from "react-hook-form"

/** Clases compartidas con SearchSelect */
export const SELECT_TRIGGER = "flex w-full cursor-pointer items-center justify-between gap-2 rounded-md bg-input text-left text-input-foreground hover-tint outline-none data-focus-visible:ring-2 data-focus-visible:ring-input-focus data-disabled:cursor-not-allowed data-disabled:opacity-60"
export const SELECT_SIZE = {
    /** Formularios: igual que un campo */
    md: "h-control px-3",
    /** Filtros: el alto normal más el marco de los buscadores */
    framed: "h-control-lg border-4 border-input-border px-3",
    /** Barras y filas estrechas */
    sm: "h-control-sm px-3 text-sm",
}
export const SELECT_LIST = "rounded-xl bg-popover text-popover-foreground shadow-xl ring-1 ring-black/20"
export const SELECT_ITEM = "flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 outline-none data-focused:bg-item-hover data-selected:font-bold data-disabled:cursor-not-allowed data-disabled:opacity-40"

export interface AppSelectOption<T extends string | number> {
    value: T
    label: string
    /** Contador o icono junto al texto */
    extra?: ReactNode
    disabled?: boolean
}

export interface AppSelectProps<T extends string | number> {
    /** Nombre para lectores de pantalla. El texto visible lo pone quien lo usa */
    label: string
    options: readonly AppSelectOption<T>[]
    /** null = nada elegido: se ve `placeholder` */
    value: T | null | undefined
    onChange: (value: T) => void
    onBlur?: () => void
    placeholder?: string
    disabled?: boolean
    invalid?: boolean
    required?: boolean
    describedBy?: string
    size?: keyof typeof SELECT_SIZE
    className?: string
    triggerClassName?: string
    /** Primera letra en mayúscula: textos guardados en minúscula */
    capitalize?: boolean
    ref?: Ref<HTMLButtonElement>
}

export default function AppSelect<T extends string | number>({ label, options, value, onChange, onBlur, placeholder, disabled, invalid, required, describedBy, size = "md", className, triggerClassName, capitalize, ref }: AppSelectProps<T>) {
    // Dentro de un diálogo la lista se pinta en él: fuera, su control de foco no deja usarla
    const [dialog, setDialog] = useState<Element | null>(null)

    const selected = options.find((option) => option.value === value)

    /** Una key vacía ("" = «Todos») no es válida en la lista */
    const keyOf = (option: T) => `option:${option}`

    return (
        <Select
            aria-label={label}
            aria-describedby={describedBy}
            value={selected ? keyOf(selected.value) : null}
            onChange={(key) => {
                const option = options.find((o) => keyOf(o.value) === key)
                if (option) onChange(option.value)
            }}
            onBlur={onBlur}
            isDisabled={disabled}
            isInvalid={invalid}
            isRequired={required}
            // Sin el aviso nativo del navegador: el error lo pinta el formulario
            validationBehavior="aria"
            className={cn("min-w-0", className)}
        >
            <div ref={(node) => { if (node) setDialog(node.closest("[role=dialog]")) }}>
                <Button ref={ref} className={cn(SELECT_TRIGGER, SELECT_SIZE[size], triggerClassName)}>
                    <span className={cn("flex min-w-0 flex-1 items-center gap-2", !selected && "opacity-70")}>
                        <span className={cn("truncate", capitalize && "first-letter:uppercase")}>{selected?.label ?? placeholder}</span>
                        {selected?.extra}
                    </span>
                    <ChevronDown className="size-icon shrink-0" aria-hidden="true" />
                </Button>
            </div>

            <Popover UNSTABLE_portalContainer={dialog ?? undefined} placement="bottom start" offset={4} className={cn(SELECT_LIST, "w-max min-w-(--trigger-width) max-w-[calc(100vw-2rem)] overflow-hidden")}>
                <ListBox className="max-h-72 overflow-y-auto p-1 outline-none">
                    {options.map((option) => (
                        <ListBoxItem key={keyOf(option.value)} id={keyOf(option.value)} textValue={option.label} isDisabled={option.disabled} className={SELECT_ITEM}>
                            {({ isSelected }) => (
                                <>
                                    <span className="flex min-w-0 flex-1 items-center gap-2">
                                        <span className={cn("break-words", capitalize && "first-letter:uppercase")}>{option.label}</span>
                                        {option.extra}
                                    </span>
                                    <Check className={cn("size-icon shrink-0", !isSelected && "invisible")} aria-hidden="true" />
                                </>
                            )}
                        </ListBoxItem>
                    ))}
                </ListBox>
            </Popover>
        </Select>
    )
}

interface AppSelectFieldProps<T extends FieldValues, TOut extends FieldValues> {
    control: Control<T, unknown, TOut>
    name: FieldPath<T>
    label: string
    options: readonly AppSelectOption<string>[]
    icon?: LucideIcon
    required?: boolean
    size?: keyof typeof SELECT_SIZE
    /** El campo desaparece del formulario al desmontarse */
    shouldUnregister?: boolean
    /** Al elegir, después de guardar el valor */
    onSelect?: (value: string) => void
    className?: string
    labelClass?: string
}

/** AppSelect con su etiqueta visible y su error, para react-hook-form */
export function AppSelectField<T extends FieldValues, TOut extends FieldValues>({ control, name, label, options, icon: Icon, required, size, shouldUnregister, onSelect, className, labelClass }: AppSelectFieldProps<T, TOut>) {
    const { field, fieldState } = useController({ control, name, shouldUnregister })

    return (
        <div className={className}>
            {/* El nombre accesible ya lo tiene el select */}
            <span aria-hidden="true" className={labelClass}>
                {Icon && <Icon className="size-icon-lg" />}
                <span>{label}</span>
                {required && <RequiredMark />}
            </span>
            <AppSelect
                ref={field.ref}
                label={label}
                options={options}
                value={(field.value as string | undefined) ?? ""}
                onChange={(value) => {
                    field.onChange(value)
                    onSelect?.(value)
                }}
                onBlur={field.onBlur}
                required={required}
                invalid={fieldState.invalid}
                size={size}
            />
            <InputError message={fieldState.error?.message} />
        </div>
    )
}
