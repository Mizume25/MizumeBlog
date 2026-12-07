// Crea los archivos base de una vista: components, constants, form y types.
// Guardar en la raiz del proyecto (junto a package.json). Uso: npm run craft <nombre>
//
//   npm run craft tag-list
//     resources/js/core/desktop/tag-list-components.tsx
//     resources/js/constants/tag-list-constants.ts
//     resources/js/core/forms/tag-list-form.tsx
//     resources/js/types/custom/tag-list-types.ts
//
// El nombre se pasa a minusculas y kebab-case ("Tag List" / "tag_list" -> "tag-list").
// Nunca sobrescribe: si un archivo ya existe, lo salta y avisa.
// Las rutas salen de craft-shared.mjs (las mismas que borra uncraft).

import fs from 'node:fs';
import path from 'node:path';
import { craftPaths, readName, rel } from './craft-shared.mjs';

const name = readName('craft');
const paths = craftPaths(name);

/** tag-list -> TagList */
const pascal = name.split('-').map((p) => p[0].toUpperCase() + p.slice(1)).join('');
/** tag-list -> TAG_LIST */
const upper = name.replace(/-/g, '_').toUpperCase();

const templates = {
    components: `/**
 * @fileoverview Componentes de ${name}
 */

import { Lang } from "@/store/lang-store";
import { ${upper}_TYPE } from "@/constants/${name}-constants";
import { ${pascal}Props } from "@/types/custom/${name}-types";

interface ${pascal}MainProps extends ${pascal}Props {
    lang: Lang,
    /** Textos de la página en el idioma activo */
    DATA: ${upper}_TYPE,
}

export const ${pascal}Main = ({ DATA }: ${pascal}MainProps) => {

    return (
        <div className="bg-mizume-secondary flex-1 flex flex-col w-full lg:p-8 rounded-2xl">
            <h1>{DATA.head}</h1>
        </div>
    )
}
`,

    constants: `/**
 * @fileoverview Constantes de ${name}
 */

import { Lang } from "@/store/lang-store";

const es = {
    head: "${pascal}",
    /** Textos del formulario (${name}-form) */
    form: {
        labels: {
            name: "Nombre",
        },
        placeholders: {
            name: "Nombre",
        },
        submit: {
            create: "Crear",
            edit: "Guardar",
            processing: "Guardando...",
        },
        delete: "Borrar",
    },
}

const en: typeof es = {
    head: "${pascal}",
    form: {
        labels: {
            name: "Name",
        },
        placeholders: {
            name: "Name",
        },
        submit: {
            create: "Create",
            edit: "Save",
            processing: "Saving...",
        },
        delete: "Delete",
    },
}

export const ${upper}_CONSTANTS: Record<Lang, typeof es> = { es, en }
export type ${upper}_TYPE = typeof es
`,

    form: `/**
 * @fileoverview Formulario de ${name}, compartido por crear y editar
 */

import { Button } from "@/components/animate-ui/components/buttons/button";
import FormField from "@/components/form-label";
import { ${upper}_TYPE } from "@/constants/${name}-constants";
import { applyServerErrors } from "@/lib/form-errors";
import { ${pascal}Input, ${pascal}Output, ${pascal}Schema } from "@/types/custom/${name}-types";
import { zodResolver } from "@hookform/resolvers/zod";
import { Pencil } from "lucide-react";
import { forwardRef, useImperativeHandle } from "react";
import { SubmitHandler, useForm } from "react-hook-form";

const FIELD_CLASS = "flex flex-col gap-2"
const LABEL_CLASS = "text-mizume-primary-foreground font-bold flex flex-row items-center gap-2"

/**
 * @interface Propiedades comunes de create y edit
 */
interface ${pascal}FormProps {
    /** Textos del formulario en el idioma activo */
    DATA: ${upper}_TYPE['form'];
    defaultValues?: Partial<${pascal}Input>;
    onSubmit: SubmitHandler<${pascal}Output>;
    head: string;
    submitLabel: string;
    /** Solo en edición: texto y acción del botón de borrar */
    deleteLabel?: string;
    onDelete?: () => void;
    processing?: boolean;
}

/**
 * @interface Acciones que el formulario expone a la página (vía ref)
 */
export interface ${pascal}FormHandler {
    /** Vuelve a los valores iniciales (tras crear con éxito) */
    resetForm: () => void;
    /** Pinta en cada campo los errores del FormRequest de Laravel */
    setServerErrors: (errors: Record<string, string>) => void;
}

const ${pascal}Form = forwardRef<${pascal}FormHandler, ${pascal}FormProps>(({ DATA, defaultValues, onSubmit, head, submitLabel, deleteLabel, onDelete, processing = false }, ref) => {

    const {
        register,
        handleSubmit,
        formState: { errors },
        reset,
        setError,
    } = useForm<${pascal}Input, unknown, ${pascal}Output>({
        resolver: zodResolver(${pascal}Schema),

        defaultValues: {
            name: '',
            ...defaultValues,
        },
    });

    // La página controla el formulario solo a través de estas dos acciones
    useImperativeHandle(ref, () => ({
        resetForm: () => reset(),
        setServerErrors: (serverErrors) => applyServerErrors(serverErrors, setError),
    }), [reset, setError]);

    return (
        <div className="bg-secondary text-secondary-foreground border-border/50 mx-auto rounded-lg border p-4 shadow-lg sm:p-8 w-full max-w-7xl h-full">
            <form onSubmit={handleSubmit(onSubmit)}>
                <div className="w-full flex flex-row flex-wrap justify-between items-center gap-4 mb-10">
                    <h2 className="font-bold text-xl italic border-b-2">
                        {head}
                    </h2>
                </div>

                <FormField
                    type="input"
                    id="name"
                    label={DATA.labels.name}
                    icon={Pencil}
                    placeholder={DATA.placeholders.name}
                    autoFocus
                    className={FIELD_CLASS}
                    labelClass={LABEL_CLASS}
                    {...register('name')}
                    error={errors.name?.message}
                />

                {/* Enviar: deshabilitado mientras la petición está en curso (evita doble envío) */}
                <div className="mt-8 flex flex-row gap-4 justify-end items-end p-3">
                    <Button
                        type="submit"
                        disabled={processing}
                        aria-busy={processing}
                        className="rounded-md bg-mizume-tertiary hover:bg-mizume-tertiary-foreground px-6 py-2 font-bold text-tertiary-foreground cursor-pointer transition-opacity  focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                    >
                        {processing ? DATA.submit.processing : submitLabel}
                    </Button>
                    {deleteLabel !== undefined && (
                        <Button
                            type="button"
                            onClick={onDelete}
                            disabled={processing}
                            aria-busy={processing}
                            className="rounded-md bg-btn-danger hover:bg-btn-danger-foreground px-6 py-2 font-bold text-tertiary-foreground cursor-pointer transition-opacity  focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                        >
                            {deleteLabel}
                        </Button>
                    )}
                </div>
            </form>
        </div>
    )

})

${pascal}Form.displayName = '${pascal}Form'

export default ${pascal}Form
`,

    types: `/**
 * @fileoverview Types de ${name}
 */

import { zText } from "@/lib/schema-messages";
import { z } from "zod";

/** Props que la página recibe de Inertia. Quita el eslint-disable al añadir el primer campo */
// eslint-disable-next-line @typescript-eslint/no-empty-object-type
export interface ${pascal}Props {
}

/**
 * Schema del formulario (${name}-form). Si lo comparten otras vistas, muévelo a types/schemas.ts
 */
export const ${pascal}Schema = z.object({
    name: zText(2, 100),
});

export type ${pascal}Output = z.output<typeof ${pascal}Schema>
export type ${pascal}Input = z.input<typeof ${pascal}Schema>
`,
};

// Cada ruta de craft-shared.mjs necesita su plantilla aquí
const missing = Object.keys(paths).filter((key) => !(key in templates));
if (missing.length) {
    console.error(`Falta la plantilla de: ${missing.join(', ')} (añádela en craft.mjs).`);
    process.exit(1);
}

let created = 0;

for (const [key, { file }] of Object.entries(paths)) {
    if (fs.existsSync(file)) {
        console.warn(`  ya existe, no se toca: ${rel(file)}`);
        continue;
    }

    fs.mkdirSync(path.dirname(file), { recursive: true });
    fs.writeFileSync(file, templates[key], 'utf8');
    console.log(`  creado: ${rel(file)}`);
    created++;
}

console.log(created ? `\n${created} archivo(s) creados para "${name}".` : `\nNo se ha creado nada para "${name}".`);
