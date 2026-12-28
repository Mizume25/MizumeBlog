/**
 * @fileoverview `<br />` del .md como espacio en blanco en la web.
 *
 * El editor visual guarda cada línea vacía como `<br />` y react-markdown enseña el HTML como texto.
 * Solo se acepta esa etiqueta: cualquier otro HTML sigue saliendo escrito tal cual.
 */

interface MdNode {
    type: string
    value?: string
    children?: MdNode[]
    data?: Record<string, unknown>
}

const ONLY_BR = /^(?:\s*<br\s*\/?>)+\s*$/i
/** Contenedores de bloques: ahí el `<br />` es una línea vacía, no un salto dentro de un texto */
const BLOCKS = new Set(['root', 'blockquote', 'listItem', 'footnoteDefinition'])

const blankLine = (): MdNode => ({
    type: 'paragraph',
    children: [],
    data: { hName: 'div', hProperties: { className: 'h-7', ariaHidden: 'true' } },
})

const visit = (node: MdNode) => {
    if (!node.children) return

    node.children = node.children.flatMap((child) => {
        if (child.type !== 'html' || !ONLY_BR.test(child.value ?? '')) return [child]
        const count = child.value!.match(/<br/gi)!.length
        return Array.from({ length: count }, () => BLOCKS.has(node.type) ? blankLine() : { type: 'break' })
    })
    node.children.forEach(visit)
}

export default function remarkLineBreaks() {
    return (tree: unknown) => visit(tree as MdNode)
}
