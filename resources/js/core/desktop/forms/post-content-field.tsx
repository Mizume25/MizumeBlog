/**
 * @fileoverview Campo del contenido del post: un archivo estrictamente .md
 */

import InputError from "@/components/input-error";
import { POST_DATA_TYPE } from "@/constants/post-constants";
import { FileText, Languages, Upload } from "lucide-react";
import { ReactNode } from "react";
import { UseFormRegisterReturn } from "react-hook-form";

interface PostContentFieldProps {
    T: POST_DATA_TYPE['form'];
    /** register('content') del formulario */
    registration: UseFormRegisterReturn;
    /** Archivo elegido (watch('content')) */
    files?: FileList;
    /** Edición: sin archivo nuevo se conserva el contenido actual */
    editing?: boolean;
    error?: string;
    /** register('content_locale'): idioma en el que se guarda el .md */
    locale: UseFormRegisterReturn;
    localeLabel: string;
    /** Etiquetas del selector (ES / EN) */
    locales: Record<"es" | "en", string>;
    /** Aviso de las imágenes del .md (PostContentImages) */
    children?: ReactNode;
}

/** Tamaño legible: 2048 → "2 KB" */
const size = (bytes: number) => bytes < 1024 * 1024
    ? `${Math.max(1, Math.round(bytes / 1024))} KB`
    : `${(bytes / 1024 / 1024).toFixed(1)} MB`

/**
 * El recuadro entero es el <label> del input file (igual que la imagen de media).
 * El input es `sr-only` (no `hidden`) para que siga siendo accesible con teclado.
 * accept limita el selector a .md; el schema (ext: 'md') lo vuelve a comprobar.
 */
export function PostContentField({ T, registration, files, editing = false, error, locale, localeLabel, locales, children }: PostContentFieldProps) {
    const file = files?.[0]

    return (
        <div className="w-full flex flex-col gap-2 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl">
            <span className="font-bold flex flex-row items-center gap-2">
                <FileText size={20} /> {T.labels.content}
            </span>

            <label className="flex w-full cursor-pointer flex-row items-center gap-4 rounded-xl border-4 border-dotted border-white/50 bg-white/20 p-4 transition-opacity duration-150 hover:opacity-90 focus-within:ring-2 focus-within:ring-input-focus">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-mizume-fourthary text-mizume-tertiary">
                    {file ? <FileText size={18} /> : <Upload size={18} />}
                </span>
                <span className="min-w-0 flex-1">
                    {file ? (
                        <>
                            <span className="block truncate font-semibold">{file.name}</span>
                            <span className="block text-xs opacity-70">{size(file.size)} · {T.hints.change}</span>
                        </>
                    ) : (
                        <span className="block font-semibold opacity-80">{T.hints.drop}</span>
                    )}
                </span>
                <input type="file" accept=".md,text/markdown" className="sr-only" {...registration} />
            </label>

            {/* El .md es de un idioma: se guarda en content.md (es) o content_en.md (en). El otro no se toca */}
            <label className="flex flex-row flex-wrap items-center gap-2 text-sm">
                <Languages size={16} aria-hidden="true" />
                <span className="font-bold">{localeLabel}</span>
                <select {...locale} className="h-9 rounded-md bg-input px-3 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus">
                    {(Object.keys(locales) as Array<keyof typeof locales>).map((code) => (
                        <option key={code} value={code}>{locales[code]}</option>
                    ))}
                </select>
            </label>

            <p className="text-xs opacity-70">{T.hints.content}{editing && ` ${T.hints.contentEdit}`}</p>
            <InputError message={error} />
            {children}
        </div>
    )
}
