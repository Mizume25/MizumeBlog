// components/ui/form-field.tsx
import { Field, Input, Label, Textarea, type InputProps, type TextareaProps } from '@headlessui/react';
import { type LucideIcon } from 'lucide-react';
import InputError from './input-error';
import RequiredMark, { type RequiredNote } from './required-mark';

/*** Propiedades Genericas */
type BaseFieldProps = {
    label: string;
    icon?: LucideIcon;
    error?: string;
    className: string,
    labelClass: string
    /** `*` rojo. Con 'required' el campo lleva aria-required, no el required nativo: su aviso taparía los errores del formulario */
    mark?: RequiredNote;
};

/** Constantes de Estilos */
const fieldStyles = 'rounded-md border-mizume-primary/20 bg-mizume-secondary p-2 text-mizume-secondary-foreground placeholder:text-mizume-secondary-foreground/40';

/** Cast de Varaiables */
type FormFieldProps =
    | (BaseFieldProps & { type: 'input' } & InputProps)
    | (BaseFieldProps & { type: 'date' } & InputProps)
    | (BaseFieldProps & { type: 'textarea' } & TextareaProps);

export default function FormField(props: FormFieldProps) {
    /**
     * Las props propias de FormField (label, icon, error, className, labelClass, mark) se sacan una vez:
     * en `control` solo quedan las del input o textarea, así no acaban como atributos del DOM.
     */
    const { label, icon: Icon, error, className, labelClass, mark, ...rest } = props;
    const control = mark === 'required' ? { ...rest, 'aria-required': true } : rest;

    const renderControl = () => {
        switch (control.type) {
            case 'textarea': {
                // eslint-disable-next-line @typescript-eslint/no-unused-vars
                const { type, ...textareaProps } = control;
                return <Textarea {...textareaProps} className={fieldStyles} />;
            }
            case 'date':
                // color-scheme oscuro: el icono nativo del calendario se ve sobre el fondo oscuro
                return <Input {...control} type="date" className={`h-control ${fieldStyles} scheme-dark`} />;
            case 'input':
            default:
                // "input" es el discriminante de FormField, no un type HTML: se sustituye por "text"
                return <Input {...control} type="text" className={`h-control ${fieldStyles}`} />;
        }
    };

    return (
        <Field className={`${className}`}>
            <Label className={`${labelClass}`}>
                {Icon && <Icon className="size-icon-lg" />}
                <span>{label}</span>
                {mark && <RequiredMark note={mark === 'required' ? undefined : mark} />}
            </Label>
            {renderControl()}
            <InputError message={error} />
        </Field>
    );
}
