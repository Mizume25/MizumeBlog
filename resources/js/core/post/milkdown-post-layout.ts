/**
 * @fileoverview Alineación de párrafos y tamaño de imágenes en el editor visual (Milkdown).
 *
 * Milkdown reescribe todo el .md desde su propio documento: lo que no conoce se pierde. Por eso los
 * esquemas `paragraph` e `image` se amplían con un atributo que se lee y se vuelve a escribir con la
 * sintaxis de lib/remark-post-layout.
 */

import type { Editor } from '@milkdown/kit/core';
import { editorViewCtx } from '@milkdown/kit/core';
import type { Ctx } from '@milkdown/kit/ctx';
import { imageSchema, paragraphSchema } from '@milkdown/kit/preset/commonmark';
import { Fragment, type Node } from '@milkdown/kit/prose/model';
import { NodeSelection, type Selection } from '@milkdown/kit/prose/state';
import { $remark } from '@milkdown/kit/utils';
import remarkPostLayout, { alignMark, clampWidth, type TextAlign, widthMark } from '@/lib/remark-post-layout';

const layoutRemark = $remark('postLayout', () => remarkPostLayout);

const isAlign = (value: unknown): value is TextAlign => value === 'left' || value === 'center' || value === 'right';

const toWidth = (value: unknown): number | null => {
    const width = Number(value);
    return value && Number.isFinite(width) ? clampWidth(width) : null;
};

const alignedParagraph = paragraphSchema.extendSchema((prev) => (ctx) => {
    const base = prev(ctx);

    return {
        ...base,
        attrs: { ...base.attrs, align: { default: null } },
        parseDOM: [{ tag: 'p', getAttrs: (dom) => ({ align: isAlign(dom.dataset.align) ? dom.dataset.align : null }) }],
        toDOM: (node) => ['p', node.attrs.align ? { 'data-align': node.attrs.align } : {}, 0],
        parseMarkdown: {
            ...base.parseMarkdown,
            runner: (state, node, type) => {
                state.openNode(type, { align: isAlign(node.align) ? node.align : null });
                if (node.children) state.next(node.children);
                state.closeNode();
            },
        },
        toMarkdown: {
            ...base.toMarkdown,
            runner: (state, node) => {
                // Un párrafo vacío no se alinea: quedaría la marca suelta en el .md
                if (!node.attrs.align || node.content.size === 0) return base.toMarkdown.runner(state, node);

                state.openNode('paragraph');
                // Un salto de línea final dejaría la marca en su propia línea
                state.next(node.lastChild?.type.name === 'hardbreak'
                    ? node.content.cut(0, node.content.size - node.lastChild.nodeSize)
                    : node.content);
                state.addNode('text', undefined, alignMark(node.attrs.align));
                state.closeNode();
            },
        },
    };
});

const sizedImage = imageSchema.extendSchema((prev) => (ctx) => {
    const base = prev(ctx);

    return {
        ...base,
        attrs: { ...base.attrs, width: { default: null } },
        parseDOM: base.parseDOM?.map((rule) => ({
            ...rule,
            getAttrs: (dom: HTMLElement) => ({
                ...(rule as { getAttrs: (dom: HTMLElement) => object }).getAttrs(dom),
                width: toWidth(dom.dataset.width),
            }),
        })),
        toDOM: ({ attrs: { width, ...attrs } }) => ['img', {
            ...attrs,
            ...(width ? { 'data-width': width, style: `width: ${width}%` } : {}),
        }],
        parseMarkdown: {
            ...base.parseMarkdown,
            runner: (state, node, type) => {
                state.addNode(type, {
                    src: node.url as string,
                    alt: (node.alt as string | null) ?? '',
                    title: (node.title as string | null) ?? '',
                    width: toWidth(node.width),
                });
            },
        },
        toMarkdown: {
            ...base.toMarkdown,
            runner: (state, node) => {
                base.toMarkdown.runner(state, node);
                if (node.attrs.width) state.addNode('text', undefined, widthMark(node.attrs.width));
            },
        },
    };
});

/** Después de commonmark (lo carga Crepe): sustituye sus esquemas sin cambiar el orden de los nodos */
export const addPostLayout = (editor: Editor) => editor.use([layoutRemark, alignedParagraph, sizedImage].flat());

// --- Alineación ---

/** Alineación del párrafo del cursor o de la imagen seleccionada; undefined si no está en un párrafo */
export const currentAlign = (ctx: Ctx): TextAlign | null | undefined => {
    const { selection } = ctx.get(editorViewCtx).state;
    const image = selectedImage(selection);
    if (image) return image.align;

    const { parent } = selection.$from;
    return parent.type === paragraphSchema.type(ctx) ? parent.attrs.align : undefined;
};

/** Alinea la imagen seleccionada o todos los párrafos que toca la selección (null = justificado) */
export const setAlign = (ctx: Ctx, align: TextAlign | null) => {
    const view = ctx.get(editorViewCtx);
    const { state } = view;
    if (selectedImage(state.selection)) return setImageAlign(ctx, align ?? 'center');

    const tr = state.tr;

    state.doc.nodesBetween(state.selection.from, state.selection.to, (node, pos) => {
        if (node.type === paragraphSchema.type(ctx)) tr.setNodeAttribute(pos, 'align', align);
    });

    if (tr.docChanged) view.dispatch(tr);
    view.focus();
};

// --- Imagen seleccionada: tamaño y alineación ---

export interface SelectedImage {
    width: number | null
    /** La de su párrafo. Sin marca, la imagen va centrada */
    align: TextAlign
}

/**
 * Imagen seleccionada, o null si no hay ninguna.
 * Recibe la selección: el primer aviso de Milkdown llega antes de que la vista tenga estado.
 */
export const selectedImage = (selection: Selection): SelectedImage | null =>
    selection instanceof NodeSelection && selection.node.type.name === 'image'
        ? { width: selection.node.attrs.width, align: selection.$from.parent.attrs.align ?? 'center' }
        : null;

export const setImageWidth = (ctx: Ctx, width: number | null) => {
    const view = ctx.get(editorViewCtx);
    if (!selectedImage(view.state.selection)) return;

    // setNodeAttribute y no setNodeMarkup: la imagen sigue seleccionada
    view.dispatch(view.state.tr.setNodeAttribute(view.state.selection.from, 'width', width));
};

/**
 * Alinea solo la imagen. La marca es del párrafo: si lo comparte con texto, la imagen pasa a uno propio
 * (ya se mostraba en su propia línea) y el texto conserva su alineación.
 */
export const setImageAlign = (ctx: Ctx, align: TextAlign) => {
    const view = ctx.get(editorViewCtx);
    const { state } = view;
    const { $from, $to } = state.selection;
    const paragraph = $from.parent;
    if (!selectedImage(state.selection) || paragraph.type !== paragraphSchema.type(ctx)) return;

    // Centrada es lo normal: no necesita marca
    const value = align === 'center' ? null : align;
    const start = $from.before();

    if (paragraph.childCount === 1) {
        view.dispatch(state.tr.setNodeAttribute(start, 'align', value));
        return;
    }

    /** Parte del texto en un párrafo igual, sin espacios ni saltos en los bordes; null si no queda nada */
    const part = (from: number, to: number) => {
        let content = paragraph.content.cut(from, to);
        const blank = (node: Node | null, edge: RegExp) =>
            node?.type.name === 'hardbreak' ? 1 : (node?.text?.match(edge)?.[0].length ?? 0);

        for (let n; (n = blank(content.firstChild, /^\s+/)) > 0;) content = content.cut(n);
        for (let n; (n = blank(content.lastChild, /\s+$/)) > 0;) content = content.cut(0, content.size - n);

        return content.size > 0 ? paragraph.copy(content) : null;
    };

    const before = part(0, $from.parentOffset);
    const own = paragraph.type.create({ ...paragraph.attrs, align: value }, paragraph.content.cut($from.parentOffset, $to.parentOffset));
    const after = part($to.parentOffset, paragraph.content.size);
    const blocks = Fragment.fromArray([before, own, after].filter((node) => node !== null));

    const index = $from.index(-1);
    // Donde no cabe otro párrafo (p. ej. una celda), se alinea el que hay
    if (!$from.node(-1).canReplace(index, index + 1, blocks)) {
        view.dispatch(state.tr.setNodeAttribute(start, 'align', value));
        return;
    }

    const tr = state.tr.replaceWith(start, $from.after(), blocks);
    view.dispatch(tr.setSelection(NodeSelection.create(tr.doc, start + (before?.nodeSize ?? 0) + 1)).scrollIntoView());
};
