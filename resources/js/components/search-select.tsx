/**
 * @fileoverview Select con buscador: un botón que abre la lista con un campo para filtrarla por nombre.
 * Para listas largas (series); las cortas usan AppSelect. Controlado; se maneja entero con el teclado.
 */

import { Check, ChevronsUpDown, Search, X } from "lucide-react"
import {
    Autocomplete,
    Button,
    Input,
    Label,
    ListBox,
    ListBoxItem,
    Popover,
    SearchField,
    Select,
    SelectValue,
} from "react-aria-components"
import { useState } from "react"
import { SELECT_ITEM, SELECT_LIST, SELECT_SIZE, SELECT_TRIGGER } from "@/components/app-select"
import InputError from "@/components/input-error"
import { cn } from "@/lib/utils"

/** Minúsculas y sin tildes: "corazon" encuentra "Corazón" */
const normalize = (value: string) => value.toLowerCase().normalize("NFD").replace(/\p{M}/gu, "").trim()

const contains = (text: string, query: string) => normalize(text).includes(normalize(query))

export interface SearchSelectOption {
    id: number
    name: string
    /** Texto pequeño junto al nombre. También se puede buscar por él */
    hint?: string | null
}

export interface SearchSelectText {
    placeholder: string
    search: string
    empty: string
    clear: string
}

interface SearchSelectProps {
    label: React.ReactNode
    labelClass?: string
    options: SearchSelectOption[]
    /** null = nada elegido */
    value: number | null
    onChange: (id: number | null) => void
    onBlur?: () => void
    error?: string
    TEXT: SearchSelectText
    size?: keyof typeof SELECT_SIZE
    className?: string
}

export default function SearchSelect({ label, labelClass, options, value, onChange, onBlur, error, TEXT, size = "md", className }: SearchSelectProps) {
    const selected = options.find((option) => option.id === value)

    // Dentro de un diálogo la lista se pinta en él: fuera, su control de foco no deja escribir en el buscador
    const [dialog, setDialog] = useState<Element | null>(null)

    return (
        <Select
            value={selected ? value : null}
            onChange={(key) => onChange(key === null ? null : Number(key))}
            onBlur={onBlur}
            isInvalid={Boolean(error)}
            placeholder={TEXT.placeholder}
            className={cn("flex min-w-0 flex-col gap-2", className)}
        >
            <Label className={labelClass}>{label}</Label>

            <div ref={(node) => { if (node) setDialog(node.closest("[role=dialog]")) }} className="relative">
                <Button className={cn(SELECT_TRIGGER, SELECT_SIZE[size])}>
                    <SelectValue className={cn("min-w-0 flex-1 truncate", selected ? "pr-9" : "opacity-70")}>
                        {selected ? [selected.name, selected.hint].filter(Boolean).join(" · ") : TEXT.placeholder}
                    </SelectValue>
                    <ChevronsUpDown className="size-icon shrink-0" aria-hidden="true" />
                </Button>
                {selected && (
                    // slot={null}: no es el botón del Select
                    <Button slot={null} onPress={() => onChange(null)} aria-label={TEXT.clear} className="absolute right-8 top-1/2 -translate-y-1/2 cursor-pointer rounded-full p-1.5 text-input-foreground outline-none hover-tint data-focus-visible:ring-2 data-focus-visible:ring-input-focus">
                        <X className="size-icon" aria-hidden="true" />
                    </Button>
                )}
            </div>

            <Popover UNSTABLE_portalContainer={dialog ?? undefined} placement="bottom start" offset={6} className={cn(SELECT_LIST, "flex max-h-80 w-(--trigger-width) min-w-64 flex-col overflow-hidden")}>
                <Autocomplete filter={contains}>
                    <SearchField aria-label={TEXT.search} autoFocus className="relative border-b border-current/15 p-2">
                        <Search className="pointer-events-none absolute left-5 top-1/2 size-icon -translate-y-1/2 opacity-85" aria-hidden="true" />
                        <Input placeholder={TEXT.search} className="h-control w-full rounded-md bg-input pl-9 pr-3 text-input-foreground outline-none placeholder:text-input-placeholder focus-visible:ring-2 focus-visible:ring-input-focus [&::-webkit-search-cancel-button]:hidden" />
                    </SearchField>
                    <ListBox
                        items={options}
                        className="min-h-0 flex-1 overflow-y-auto p-1 outline-none"
                        renderEmptyState={() => <p className="px-3 py-6 text-center text-sm opacity-85">{TEXT.empty}</p>}
                    >
                        {(option) => (
                            <ListBoxItem
                                id={option.id}
                                textValue={[option.name, option.hint].filter(Boolean).join(" ")}
                                className={SELECT_ITEM}
                            >
                                {({ isSelected }) => (
                                    <>
                                        <span className="min-w-0 flex-1 break-words">{option.name}</span>
                                        {option.hint && <span className="shrink-0 text-xs font-normal opacity-85">{option.hint}</span>}
                                        <Check className={cn("size-icon shrink-0", !isSelected && "invisible")} aria-hidden="true" />
                                    </>
                                )}
                            </ListBoxItem>
                        )}
                    </ListBox>
                </Autocomplete>
            </Popover>

            <InputError message={error} />
        </Select>
    )
}
