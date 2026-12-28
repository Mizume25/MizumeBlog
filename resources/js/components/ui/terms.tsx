import AppCheckbox from '@/components/app-checkbox';

interface TermsProps {
    id: number,
    value: string,
    className: string,
    checked?: boolean,
    onCheckedChange: (id: number, checked: boolean) => void
}

export function Terms({ id, value, className, checked = false, onCheckedChange }: TermsProps) {
    return (
        <label className={className}>
            <AppCheckbox checked={checked} onChange={(on) => onCheckedChange(id, on)} />
            {value}
        </label>
    );
}
