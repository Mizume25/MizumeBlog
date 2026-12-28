/**
 * @fileoverview Marcas de Markdown tenues en el bloque del cursor (`##`, `**`, `*`…), como en Obsidian.
 *
 * Son decoraciones: se dibujan encima del documento, no forman parte de él. No se pueden seleccionar
 * ni borrar, y nunca llegan al .md. El aspecto está en post-editor.css ([data-md]).
 */

import type { Editor } from '@milkdown/kit/core';
import type { Mark } from '@milkdown/kit/prose/model';
import { type EditorState, Plugin } from '@milkdown/kit/prose/state';
import { Decoration, DecorationSet } from '@milkdown/kit/prose/view';
import { $prose } from '@milkdown/kit/utils';

/** Marca de Milkdown → lo que se escribe antes y después en Markdown */
const INLINE: Record<string, (mark: Mark) => [open: string, close: string]> = {
    link: (mark) => ['[', `](${mark.attrs.href})`],
    strong: () => ['**', '**'],
    emphasis: () => ['*', '*'],
    strike_through: () => ['~~', '~~'],
    inlineCode: () => ['`', '`'],
};

interface Run {
    mark: Mark;
    from: number;
    to: number;
}

const widget = (pos: number, text: string, side: number) => Decoration.widget(pos, () => {
    const span = document.createElement('span');
    span.dataset.md = text;
    return span;
}, { side, marks: [], ignoreSelection: true, key: `${text}:${side}` });

/**
 * Tramos seguidos de cada marca en el bloque: un texto con dos formatos llega partido en varios nodos.
 */
const markRuns = ({ $from }: EditorState['selection']): Run[] => {
    const runs: Run[] = [];
    const start = $from.start();

    $from.parent.forEach((node, offset) => {
        const from = start + offset;
        node.marks.filter((mark) => mark.type.name in INLINE).forEach((mark) => {
            const open = runs.find((run) => run.to === from && run.mark.eq(mark));
            if (open) open.to = from + node.nodeSize;
            else runs.push({ mark, from, to: from + node.nodeSize });
        });
    });

    // El tramo largo envuelve al corto: así `***` abre y cierra en el orden correcto
    return runs.sort((a, b) => (b.to - b.from) - (a.to - a.from));
};

const decorate = (state: EditorState) => {
    const { selection, doc } = state;
    const { $from } = selection;
    const block = $from.parent;
    if (!block.isTextblock || block.type.spec.code) return DecorationSet.empty;

    let prefix = '';
    for (let depth = $from.depth - 1; depth > 0; depth--) {
        if ($from.node(depth).type.name === 'blockquote') prefix += '> ';
    }
    if (block.type.name === 'heading') prefix += `${'#'.repeat(block.attrs.level)} `;

    const runs = markRuns(selection);

    return DecorationSet.create(doc, [
        ...(prefix ? [Decoration.node($from.before(), $from.after(), { 'data-md': prefix })] : []),
        // Siempre a la derecha del cursor, y las de cierre antes que las de apertura
        ...runs.flatMap(({ mark, from, to }, i) => {
            const [open, close] = INLINE[mark.type.name](mark);
            return [widget(from, open, 100 + i), widget(to, close, 50 - i)];
        }),
    ]);
};

export const addMarkdownMarks = (editor: Editor) => editor.use(
    $prose(() => new Plugin({ props: { decorations: decorate } })),
);
