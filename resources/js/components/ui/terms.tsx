import { cn } from '@/lib/utils';

interface TermsProps {
    id: number,
    value: string,
    className?: string,
    checked?: boolean,
    onCheckedChange: (id: number, checked: boolean) => void
}

/** Etiqueta de filtro. Sin casilla: las elegidas ya se ven aparte, en «Seleccionados» */
export function Terms({ id, value, className, checked = false, onCheckedChange }: TermsProps) {
    return (
        <button
            type="button"
            aria-pressed={checked}
            onClick={() => onCheckedChange(id, !checked)}
            className={cn("text-start transition-colors hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus", className)}
        >
            {value}
        </button>
    );
}
