/**
 * @fileoverview Comandos propios de la barra de MDEditor.
 *
 * Fórmulas para remarkMath + rehypeMathjax (los usa MarkdownRenderer):
 *  - en línea: $...$
 *  - en bloque: $$ ... $$ (líneas propias)
 */

import { commands, ICommand, TextAreaTextApi, TextState } from '@uiw/react-md-editor';
import { AlignCenter, AlignJustify, AlignLeft, AlignRight, Scaling, Sigma, SquareSigma } from 'lucide-react';
import { alignEdit, IMAGE_WIDTHS, type TextAlign, type TextEdit, widthEdit } from '@/lib/remark-post-layout';

/**
 * Envuelve la selección entre `before` y `after`.
 * Sin selección deja el cursor entre los delimitadores para escribir directamente.
 */
const wrap = (state: TextState, api: TextAreaTextApi, before: string, after: string) => {
    const selected = state.selectedText;

    api.replaceSelection(`${before}${selected}${after}`);

    const start = state.selection.start + before.length;
    api.setSelectionRange({ start, end: start + selected.length });
};

/** Fórmula en línea: $x^2$ */
export const mathInline: ICommand = {
    name: 'math-inline',
    keyCommand: 'math-inline',
    buttonProps: { 'aria-label': 'Inline formula ($...$)', title: 'Inline formula ($...$)' },
    icon: <Sigma className="size-icon-sm" />,
    execute: (state, api) => wrap(state, api, '$', '$'),
};

/** Fórmula en bloque: $$ en líneas propias (remarkMath lo exige para el modo display) */
export const mathBlock: ICommand = {
    name: 'math-block',
    keyCommand: 'math-block',
    buttonProps: { 'aria-label': 'Block formula ($$...$$)', title: 'Block formula ($$...$$)' },
    icon: <SquareSigma className="size-icon-sm" />,
    execute: (state, api) => wrap(state, api, '\n$$\n', '\n$$\n'),
};

/** Textos de la maquetación: los mismos en el editor visual y en el modo Markdown */
export interface LayoutLabels {
    alignLeft: string
    alignCenter: string
    alignRight: string
    alignJustify: string
    /** Nombre del menú de tamaños */
    imageSize: string
    /** Tamaño propio de la imagen, sin marca */
    originalSize: string
}

/** Aplica un cambio sobre el texto y deja el cursor al final de lo cambiado */
const applyEdit = (api: TextAreaTextApi, edit: TextEdit | null) => {
    if (!edit) return;
    api.setSelectionRange({ start: edit.start, end: edit.end });
    api.replaceSelection(edit.text);
};

const layoutButton = (name: string, label: string, icon: ICommand['icon'], edit: (state: TextState) => TextEdit | null): ICommand => ({
    name,
    keyCommand: name,
    buttonProps: { 'aria-label': label, title: label },
    icon,
    execute: (state, api) => applyEdit(api, edit(state)),
});

/** Alineación del párrafo del cursor y tamaño de la imagen del cursor (ver lib/remark-post-layout) */
const layoutCommands = (t: LayoutLabels): ICommand[] => {
    const align = (value: TextAlign | null) => ({ text, selection }: TextState) => alignEdit(text, selection.start, selection.end, value);
    const width = (value: number | null) => ({ text, selection }: TextState) => widthEdit(text, selection.start, value);

    return [
        layoutButton('align-left', t.alignLeft, <AlignLeft className="size-icon-sm" />, align('left')),
        layoutButton('align-center', t.alignCenter, <AlignCenter className="size-icon-sm" />, align('center')),
        layoutButton('align-right', t.alignRight, <AlignRight className="size-icon-sm" />, align('right')),
        layoutButton('align-justify', t.alignJustify, <AlignJustify className="size-icon-sm" />, align(null)),
        commands.group([
            ...IMAGE_WIDTHS.map((value) => layoutButton(`image-${value}`, `${t.imageSize}: ${value} %`, <span>{value} %</span>, width(value))),
            layoutButton('image-original', `${t.imageSize}: ${t.originalSize}`, <span>{t.originalSize}</span>, width(null)),
        ], {
            name: 'image-size',
            groupName: 'image-size',
            icon: <Scaling className="size-icon-sm" />,
            buttonProps: { 'aria-label': t.imageSize, title: t.imageSize },
        }),
    ];
};

/**
 * Barra por defecto + separador + maquetación + separador + fórmulas.
 * El botón de imagen no escribe ![image](url): llama a `onImage`, que abre el diálogo de imágenes.
 */
export const editorCommands = (imageLabel: string, layout: LayoutLabels, onImage: (state: TextState) => void): ICommand[] => [
    ...commands.getCommands().map((command): ICommand => command.keyCommand !== 'image' ? command : {
        name: 'image',
        keyCommand: 'image',
        shortcuts: commands.image.shortcuts,
        icon: commands.image.icon,
        buttonProps: { 'aria-label': imageLabel, title: imageLabel },
        execute: (state) => onImage(state),
    }),
    commands.divider,
    ...layoutCommands(layout),
    commands.divider,
    mathInline,
    mathBlock,
];

/** Imagen en Markdown. Se escapan los caracteres que romperían el texto alternativo o el enlace */
export const imageMarkdown = ({ src, alt }: { src: string; alt: string }): string => {
    const text = alt.replace(/\s+/g, ' ').replace(/[\\[\]]/g, '\\$&');
    const url = src.replace(/\s/g, '%20').replace(/\(/g, '%28').replace(/\)/g, '%29');

    return `![${text}](${url})`;
};
