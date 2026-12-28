import { Checkbox, CheckboxIndicator } from "@/components/animate-ui/primitives/radix/checkbox"
import { cn } from "@/lib/utils"
import { ComponentProps } from "react"

interface AppCheckboxProps extends Omit<ComponentProps<typeof Checkbox>, "checked" | "defaultChecked" | "onCheckedChange" | "onChange" | "children"> {
    checked: boolean
    onChange: (checked: boolean) => void
}

/**
 * La casilla de toda la web: no uses `<input type="checkbox">`.
 * Con texto al lado, dentro de un `<label>` o con `id` y `htmlFor`.
 */
export default function AppCheckbox({ checked, onChange, className, ...props }: AppCheckboxProps) {
    return (
        <Checkbox
            {...props}
            checked={checked}
            onCheckedChange={(value) => onChange(value === true)}
            className={cn(
                "flex size-5 shrink-0 cursor-pointer items-center justify-center rounded-sm border-2 border-current hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-60",
                className,
            )}
        >
            <CheckboxIndicator className="size-icon-sm" />
        </Checkbox>
    )
}
