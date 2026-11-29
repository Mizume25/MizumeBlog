// components/ui/form-field.tsx
import { Field, Input, Label, Select, Textarea, type InputProps, type SelectProps, type TextareaProps } from '@headlessui/react';
import { type LucideIcon } from 'lucide-react';
import InputError from './input-error';

/*** Propiedades Genericas */
type BaseFieldProps = {
    label: string;
    icon?: LucideIcon;
    error?: string;
    className: string,
    labelClass: string
};

type SelectOption = { value: string; label: string };

/** Constantes de Estilos */
const fieldStyles = 'rounded-md border-mizume-primary/20 bg-mizume-secondary p-2 text-mizume-secondary-foreground placeholder:text-mizume-secondary-foreground/40';

/** Cast de Varaiables */
type FormFieldProps =
    | (BaseFieldProps & { type: 'input' } & InputProps)
    | (BaseFieldProps & { type: 'date' } & InputProps)
    | (BaseFieldProps & { type: 'select'; options: SelectOption[] } & Omit<SelectProps, 'children'>)
    | (BaseFieldProps & { type: 'textarea' } & TextareaProps);

export default function FormField(props: FormFieldProps) {
    /**
     * Las props propias de FormField (label, icon, error, className, labelClass) se sacan una vez:
     * en `control` solo quedan las del input/select/textarea, así no acaban como atributos del DOM.
     */
    const { label, icon: Icon, error, className, labelClass, ...control } = props;

    const renderControl = () => {
        switch (control.type) {
            case 'select': {
                // `type` es el discriminante de FormField: se descarta para que no llegue al DOM
                // eslint-disable-next-line @typescript-eslint/no-unused-vars
                const { type, options, ...selectProps } = control;
                return (
                    <Select {...selectProps} className={`${fieldStyles} capitalize`}>
                        {options.map((opt) => (
                            <option key={opt.value} value={opt.value} className="bg-white/30 text-black capitalize">
                                {opt.label}
                            </option>
                        ))}
                    </Select>
                );
            }
            case 'textarea': {
                // eslint-disable-next-line @typescript-eslint/no-unused-vars
                const { type, ...textareaProps } = control;
                return <Textarea {...textareaProps} className={fieldStyles} />;
            }
            case 'date':
                // color-scheme oscuro: el icono nativo del calendario se ve sobre el fondo oscuro
                return <Input {...control} type="date" className={`${fieldStyles} scheme-dark`} />;
            case 'input':
            default:
                // "input" es el discriminante de FormField, no un type HTML: se sustituye por "text"
                return <Input {...control} type="text" className={fieldStyles} />;
        }
    };

    return (
        <Field className={`${className}`}>
            <Label className={`${labelClass}`}>
                {Icon && <Icon size={20} />}
                <span>{label}</span>
            </Label>
            {renderControl()}
            <InputError message={error} />
        </Field>
    );
}
