/**
 * @fileoverview Maquetación propia del Markdown de los posts: alineación de párrafos y tamaño de imágenes.
 *
 * - Párrafo: `Texto {align=center}`, al final (left, center, right; sin marca = justificado).
 * - Imagen: `![alt](url){width=50%}`, justo detrás (10–100 %; sin marca = su tamaño).
 *
 * Es el único sitio que conoce la sintaxis en el cliente: la usan la web (MarkdownRenderer), el editor
 * visual (milkdown-post-layout) y la barra del modo Markdown (md-commands). En PHP, el mismo criterio
 * está en MarkdownService (IMAGE_WIDTH, ALIGN) y en Markdown\PostLayoutExtension (PDF).
 *
 * Solo se aceptan esos valores: no es una puerta para escribir HTML ni estilos en el .md.
 */

/** Alineaciones que se escriben en el .md. null = justificado, la normal */
export type TextAlign = 'left' | 'center' | 'right'

export const IMAGE_WIDTHS = [25, 50, 75, 100] as const

const ALIGN = /[ \t]*\{align=(left|center|right|justify)\}[ \t]*$/
const WIDTH = /^\{width=(\d{1,3})%\}/

/** Nodo mdast con lo justo que se usa aquí */
interface MdNode {
    type: string
    value?: string
    children?: MdNode[]
    data?: Record<string, unknown>
    align?: unknown
    width?: unknown
}

export const alignMark = (align: TextAlign) => ` {align=${align}}`
export const widthMark = (width: number) => `{width=${width}%}`

export const clampWidth = (width: number) => Math.min(Math.max(Math.round(width), 10), 100)

/** Guarda el valor en el nodo (Milkdown) y como atributo data-* del HTML (react-markdown) */
const mark = (node: MdNode, key: 'align' | 'width', value: string | number) => {
    node[key] = value
    node.data = { ...node.data, hProperties: { ...(node.data?.hProperties as object | undefined), [`data-${key}`]: String(value) } }
}

const applyWidths = (children: MdNode[]) => children.forEach((node, i) => {
    const next = children[i + 1]
    const match = node.type === 'image' && next?.type === 'text' ? next.value?.match(WIDTH) : null
    if (!match) return

    next.value = next.value!.slice(match[0].length)
    mark(node, 'width', clampWidth(Number(match[1])))
})

const applyAlign = (paragraph: MdNode) => {
    const children = paragraph.children!
    const last = children.at(-1)
    const match = last?.type === 'text' ? last.value?.match(ALIGN) : null
    if (!match) return

    last!.value = last!.value!.slice(0, -match[0].length).replace(/\n$/, '')

    if (match[1] !== 'justify') mark(paragraph, 'align', match[1])
}

const visit = (node: MdNode) => {
    if (!node.children) return

    applyWidths(node.children)
    if (node.type === 'paragraph') applyAlign(node)

    // Textos que solo eran la marca (y el salto que la precedía)
    if (node.type === 'paragraph') {
        node.children = node.children.filter((child) => child.type !== 'text' || child.value !== '')
        if (node.align && node.children.at(-1)?.type === 'break') node.children.pop()
    }

    node.children.forEach(visit)
}

/** Plugin de remark: lee las marcas y las quita del texto */
export default function remarkPostLayout() {
    return (tree: unknown) => visit(tree as MdNode)
}

// --- Modo Markdown: cambios sobre el texto ---

/** El texto sin marcas ni líneas vacías del editor (`<br />`), para contar palabras */
export const withoutMarks = (text: string) =>
    text.replace(/\)\{width=\d{1,3}%\}/g, ')').replace(/[ \t]*\{align=(?:left|center|right|justify)\}[ \t]*$/gm, '').replace(/<br\s*\/?>/gi, ' ')

/** Un cambio de texto: sustituir [start, end) por `text` */
export interface TextEdit { start: number, end: number, text: string }

/** Líneas que no son un párrafo: encabezados, listas, citas, tablas, bloques de código, fórmulas y separadores */
const NOT_PARAGRAPH = /^\s{0,3}(?:#{1,6}\s|[-*+]\s|\d+[.)]\s|>|\||```|~~~|\$\$|(?:[-*_]\s*){3,}$)/

/**
 * Alinea los párrafos que toca la selección (null = quitar la marca, justificado).
 * Los párrafos se separan con líneas en blanco; el resto de bloques no se toca.
 */
export function alignEdit(text: string, start: number, end: number, align: TextAlign | null): TextEdit | null {
    const before = text.lastIndexOf('\n\n', Math.max(start - 1, 0))
    const from = before === -1 ? 0 : before + 2
    const after = text.indexOf('\n\n', Math.max(end, from))
    const to = after === -1 ? text.length : after

    const result = text.slice(from, to).split(/(\n{2,})/).map((block) => {
        if (!block.trim() || NOT_PARAGRAPH.test(block)) return block
        const tail = block.match(/\s*$/)![0]
        const clean = block.trimEnd().replace(ALIGN, '')
        return clean + (align ? alignMark(align) : '') + tail
    }).join('')

    return result === text.slice(from, to) ? null : { start: from, end: to, text: result }
}

const IMAGE = /!\[(?:[^\]\\]|\\.)*\]\((?:<[^<>\n]+>|[^\s<>()]+)(?:[ \t]+(?:"[^"]*"|'[^']*'))?[ \t]*\)(\{width=\d{1,3}%\})?/g

/** Tamaño de la imagen en la que está el cursor o, si no, de la primera de su línea. null = sin imagen */
export function widthEdit(text: string, cursor: number, width: number | null): TextEdit | null {
    const lineStart = text.lastIndexOf('\n', cursor - 1) + 1
    const lineEnd = text.indexOf('\n', cursor)

    const images = [...text.matchAll(IMAGE)].map((m) => ({ start: m.index, end: m.index + m[0].length, mark: m[1]?.length ?? 0 }))
    const image = images.find((i) => cursor >= i.start && cursor <= i.end)
        ?? images.find((i) => i.start >= lineStart && i.end <= (lineEnd === -1 ? text.length : lineEnd))

    return image ? { start: image.end - image.mark, end: image.end, text: width === null ? '' : widthMark(width) } : null
}
