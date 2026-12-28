/**
 * @fileoverview Editor de posts con tres modos: Lectura (como en la web), Preview (Milkdown Crepe) y Código (MDEditor).
 * Todos trabajan sobre la misma cadena Markdown; el borrador y el guardado son de usePostEditor.
 * Las imágenes que se suben desde PostMediaDialog se guardan al momento (galería del post).
 */

import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Crepe } from '@milkdown/crepe';
import { commandsCtx, editorViewCtx } from '@milkdown/kit/core';
import type { Ctx } from '@milkdown/kit/ctx';
import { addBlockTypeCommand, headingSchema, insertImageCommand } from '@milkdown/kit/preset/commonmark';
import MDEditor from '@uiw/react-md-editor';
import { AlignCenter, AlignLeft, AlignRight, Save } from 'lucide-react';
import '@milkdown/crepe/theme/common/style.css';
import '@milkdown/crepe/theme/frame.css';
import '../../../css/post-editor.css';
import AppSelect from '@/components/app-select';
import { addMarkdownMarks } from '@/core/post/milkdown-markdown-marks';
import { editorCommands, imageMarkdown } from '@/core/post/md-commands';
import MarkdownRenderer from '@/core/post/MarkdownRenderer';
import { addPostLayout, currentAlign, type SelectedImage, selectedImage, setAlign, setImageAlign, setImageWidth } from '@/core/post/milkdown-post-layout';
import PostMediaDialog, { type PostImage } from '@/core/post/PostMediaDialog';
import { IMAGE_WIDTHS, withoutMarks } from '@/lib/remark-post-layout';
import MarkdownService from '@/services/MarkdownService';

type Lang = 'es' | 'en';

const MODES = ['read', 'preview', 'code'] as const;

type Mode = (typeof MODES)[number];

interface EditorProps {
    value: string;
    onChange: (value: string) => void;
    lang: Lang;
}

interface PostEditorProps extends EditorProps {
    /** POST a la galería del post */
    uploadUrl: string;
    dirty: boolean;
    saving: boolean;
    onSave: () => void;
    /** Pie del editor: descargar, versiones… (PostEditorPanel) */
    tools?: React.ReactNode;
    /** Botón de información, en la barra de arriba (PostEditorPanel) */
    info?: React.ReactNode;
}

/** Inserta la imagen elegida donde estaba el cursor al abrir el diálogo */
type InsertImage = (image: PostImage) => void;

interface VisualEditorProps extends EditorProps {
    /** Abre el diálogo de imágenes */
    onPickImage: (insert: InsertImage) => void;
    /** Envía ya lo último escrito: Milkdown avisa con retraso y al cambiar de modo se perdería */
    flushRef: React.RefObject<(() => void) | null>;
}

const LABELS = {
    es: {
        paragraph: 'Párrafo', section: 'Sección', subtitle: 'Subtítulo', heading: 'Apartado',
        placeholder: 'Empieza a escribir, o pulsa / para insertar un bloque…',
        link: 'Pega un enlace…',
        bold: 'Negrita', italic: 'Cursiva', strike: 'Tachado', linkButton: 'Enlace', newSection: 'Nueva sección',
        text: 'Texto', lists: 'Listas', bullet: 'Lista', ordered: 'Lista numerada',
        insert: 'Insertar', quote: 'Cita', divider: 'Separador', image: 'Imagen', table: 'Tabla', math: 'Fórmula',
        mode: 'Modo', modes: { read: 'Lectura', preview: 'Preview', code: 'Código' }, empty: 'Aún no hay texto.', sections: 'secciones', words: 'palabras',
        alignLeft: 'Alinear a la izquierda', alignCenter: 'Centrar', alignRight: 'Alinear a la derecha', alignJustify: 'Justificar',
        imageAlign: 'Alineación de la imagen', imageSize: 'Tamaño de la imagen', originalSize: 'Original',
        unsaved: 'Cambios sin guardar', save: 'Guardar', saving: 'Guardando…',
    },
    en: {
        paragraph: 'Paragraph', section: 'Section', subtitle: 'Subtitle', heading: 'Heading',
        placeholder: 'Start writing, or press / to insert a block…',
        link: 'Paste a link…',
        bold: 'Bold', italic: 'Italic', strike: 'Strikethrough', linkButton: 'Link', newSection: 'New section',
        text: 'Text', lists: 'Lists', bullet: 'List', ordered: 'Numbered list',
        insert: 'Insert', quote: 'Quote', divider: 'Divider', image: 'Image', table: 'Table', math: 'Formula',
        mode: 'Mode', modes: { read: 'Reading', preview: 'Preview', code: 'Code' }, empty: 'There is no text yet.', sections: 'sections', words: 'words',
        alignLeft: 'Align left', alignCenter: 'Center', alignRight: 'Align right', alignJustify: 'Justify',
        imageAlign: 'Image alignment', imageSize: 'Image size', originalSize: 'Original',
        unsaved: 'Unsaved changes', save: 'Save', saving: 'Saving…',
    },
} as const;

const IMAGE_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>';

const SECTION_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h8M4 18h8M18 13v6M15 16h6"/></svg>';

/** Botones de alineación de la barra visual (null = justificado, la normal) */
const ALIGN_BUTTONS = [
    { key: 'align-left', value: 'left', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h10M4 18h13"/></svg>' },
    { key: 'align-center', value: 'center', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M7 12h10M5 18h14"/></svg>' },
    { key: 'align-right', value: 'right', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M10 12h10M7 18h13"/></svg>' },
    { key: 'align-justify', value: null, icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>' },
] as const;

/** Barra de la imagen seleccionada */
const IMAGE_ALIGNS = [
    { value: 'left', label: 'alignLeft', Icon: AlignLeft },
    { value: 'center', label: 'alignCenter', Icon: AlignCenter },
    { value: 'right', label: 'alignRight', Icon: AlignRight },
] as const;

const IMAGE_BUTTON = 'rounded-md px-2.5 py-1.5 transition-colors cursor-pointer hover-tint focus-visible:outline-2 focus-visible:outline-md-accent aria-pressed:bg-md-accent/25 aria-pressed:font-bold';

/** Editor visual. Se monta con el valor inicial y después solo notifica cambios. */
function VisualEditor({ value, onChange, lang, onPickImage, flushRef }: VisualEditorProps) {
    const hostRef = useRef<HTMLDivElement>(null);
    const latestValue = useRef(value);
    const onChangeRef = useRef(onChange);
    const onPickImageRef = useRef(onPickImage);

    const crepeRef = useRef<Crepe | null>(null);
    /** Imagen seleccionada en el texto: muestra su barra (alineación y tamaño) */
    const [image, setImage] = useState<SelectedImage | null>(null);

    // Antes del efecto de montaje: al cambiar de idioma se recrea con lo ya escrito
    useEffect(() => {
        latestValue.current = value;
        onChangeRef.current = onChange;
        onPickImageRef.current = onPickImage;
    }, [value, onChange, onPickImage]);

    useEffect(() => {
        const host = hostRef.current;
        if (!host) return;

        const t = LABELS[lang];

        // Raíz propia por montaje: destroy() es asíncrono y StrictMode monta dos veces
        const root = document.createElement('div');
        host.appendChild(root);

        const crepe = new Crepe({
            root,
            defaultValue: latestValue.current,
            // ImageBlock desactivado: guarda la proporción en el alt y destruye el texto alternativo
            features: {
                [Crepe.Feature.TopBar]: true,
                [Crepe.Feature.Toolbar]: false,
                [Crepe.Feature.ImageBlock]: false,
            },
            featureConfigs: {
                [Crepe.Feature.Placeholder]: { text: t.placeholder, mode: 'doc' },
                [Crepe.Feature.LinkTooltip]: { inputPlaceholder: t.link },
                [Crepe.Feature.TopBar]: {
                    // Sin H1: la paginación y el índice empiezan en ##
                    headingOptions: [
                        { label: t.paragraph, level: null },
                        { label: t.section, level: 2 },
                        { label: t.subtitle, level: 3 },
                        { label: t.heading, level: 4 },
                    ],
                    buildTopBar: (builder) => {
                        const keep = (key: string, hidden: string[]) => {
                            const { group } = builder.getGroup(key);
                            group.items = group.items.filter((item) => !hidden.includes(item.key));
                        };
                        keep('formatting', ['code']);
                        keep('list', ['task-list']);
                        keep('block', ['code-block']);

                        // Con las listas: GroupBuilder solo añade grupos nuevos al final de la barra
                        const list = builder.getGroup('list');
                        ALIGN_BUTTONS.forEach(({ key, value, icon }) => list.addItem(key, {
                            icon,
                            active: (ctx) => currentAlign(ctx) === value,
                            onRun: (ctx) => {
                                setAlign(ctx, value);
                                setImage(selectedImage(ctx.get(editorViewCtx).state.selection));
                            },
                        }));

                        const insert = builder.getGroup('insert');

                        insert.addItem('image', {
                            icon: IMAGE_ICON,
                            active: () => false,
                            onRun: (ctx) => {
                                // El editor conserva la posición del cursor mientras el diálogo está abierto
                                onPickImageRef.current((image) => {
                                    ctx.get(commandsCtx).call(insertImageCommand.key, image);
                                });
                            },
                        });

                        insert.addItem('new-section', {
                            icon: SECTION_ICON,
                            active: () => false,
                            onRun: (ctx) => {
                                ctx.get(commandsCtx).call(addBlockTypeCommand.key, {
                                    nodeType: headingSchema.type(ctx),
                                    attrs: { level: 2 },
                                });
                            },
                        });
                    },
                },
                [Crepe.Feature.BlockEdit]: {
                    textGroup: {
                        label: t.text,
                        text: { label: t.paragraph },
                        h1: null,
                        h2: { label: t.section },
                        h3: { label: t.subtitle },
                        h4: { label: t.heading },
                        h5: null,
                        h6: null,
                        quote: { label: t.quote },
                        divider: { label: t.divider },
                    },
                    listGroup: {
                        label: t.lists,
                        bulletList: { label: t.bullet },
                        orderedList: { label: t.ordered },
                        taskList: null,
                    },
                    advancedGroup: {
                        label: t.insert,
                        table: { label: t.table },
                        math: { label: t.math },
                        codeBlock: null,
                    },
                },
            },
        });

        addPostLayout(crepe.editor);
        addMarkdownMarks(crepe.editor);

        /** Último Markdown enviado; null hasta que el editor está listo */
        let sent: string | null = null;
        let flushed = false;

        crepe.on((listener) => {
            listener.selectionUpdated((_ctx, selection) => setImage(selectedImage(selection)));
            listener.markdownUpdated((_ctx, markdown, previous) => {
                if (flushed || markdown === previous) return;
                sent = markdown;
                onChangeRef.current(markdown);
            });
        });

        // La barra de Crepe no da nombre a sus botones: mismo orden que los grupos de buildTopBar
        const ready = crepe.create().then(() => {
            const names = [t.bold, t.italic, t.strike, t.bullet, t.ordered, t.alignLeft, t.alignCenter, t.alignRight, t.alignJustify, t.linkButton, t.table, t.image, t.newSection, t.math, t.quote, t.divider];
            root.querySelectorAll<HTMLButtonElement>('.milkdown-top-bar button').forEach((button, i) => {
                const name = names[i - 1];
                if (!name) return;
                button.title = name;
                button.setAttribute('aria-label', name);
            });

            // Los botones de Crepe solo escuchan pointerdown: sin esto, no responden al teclado
            root.querySelector('.milkdown-top-bar')?.addEventListener('keydown', (event) => {
                const { key, target } = event as KeyboardEvent;
                if ((key !== 'Enter' && key !== ' ') || !(target instanceof HTMLButtonElement)) return;
                event.preventDefault();
                target.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, cancelable: true }));
            });

            crepeRef.current = crepe;
            // Punto de partida: al escribirlo, Milkdown puede cambiar detalles del .md que no son ediciones
            sent ??= crepe.getMarkdown();
            flushRef.current = () => {
                const markdown = crepe.getMarkdown();
                flushed = true;
                if (markdown !== sent) onChangeRef.current(markdown);
            };
        });

        return () => {
            crepeRef.current = null;
            flushRef.current = null;
            setImage(null);
            ready.then(() => crepe.destroy()).finally(() => root.remove());
        };
    }, [lang, flushRef]);

    /** Cambia la imagen seleccionada y refresca su barra */
    const editImage = (change: (ctx: Ctx) => void) => crepeRef.current?.editor.action((ctx) => {
        change(ctx);
        setImage(selectedImage(ctx.get(editorViewCtx).state.selection));
    });

    const t = LABELS[lang];

    return (
        <>
            <div ref={hostRef} />
            {image && (
                <div className="sticky bottom-2 z-20 flex h-0 items-end justify-center">
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border border-md-border bg-mizume-fourthary p-1.5 text-xs text-md-text shadow-lg">
                        <div role="group" aria-label={t.imageAlign} className="flex items-center gap-1">
                            {IMAGE_ALIGNS.map(({ value, label, Icon }) => (
                                <button
                                    key={value}
                                    type="button"
                                    aria-pressed={image.align === value}
                                    aria-label={t[label]}
                                    title={t[label]}
                                    onMouseDown={(e) => e.preventDefault()}
                                    onClick={() => editImage((ctx) => setImageAlign(ctx, value))}
                                    className={IMAGE_BUTTON}
                                >
                                    <Icon className="size-icon" aria-hidden="true" />
                                </button>
                            ))}
                        </div>
                        <div role="group" aria-label={t.imageSize} className="flex flex-wrap items-center gap-1">
                            <span className="px-1.5 font-bold" aria-hidden="true">{t.imageSize}</span>
                            {[...IMAGE_WIDTHS, null].map((width) => (
                                <button
                                    key={width ?? 'original'}
                                    type="button"
                                    aria-pressed={image.width === width}
                                    // Sin quitar el foco al editor: la imagen sigue seleccionada
                                    onMouseDown={(e) => e.preventDefault()}
                                    onClick={() => editImage((ctx) => setImageWidth(ctx, width))}
                                    className={IMAGE_BUTTON}
                                >
                                    {width === null ? t.originalSize : `${width} %`}
                                </button>
                            ))}
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}

export default function PostEditor({ value, onChange, lang, uploadUrl, dirty, saving, onSave, tools, info }: PostEditorProps) {
    const [mode, setMode] = useState<Mode>('preview');
    const flushRef = useRef<(() => void) | null>(null);
    const t = LABELS[lang];

    /** Diálogo de imágenes: cada modo indica cómo insertar la suya */
    const [picking, setPicking] = useState(false);
    const insertRef = useRef<InsertImage | null>(null);

    const pickImage = useCallback((insert: InsertImage) => {
        insertRef.current = insert;
        setPicking(true);
    }, []);

    /** Modo Markdown: se inserta tras la selección (no la sustituye) */
    const commands = useMemo(() => editorCommands(t.image, t, ({ text, selection }) => pickImage((image) => {
        onChange(text.slice(0, selection.end) + imageMarkdown(image) + text.slice(selection.end));
    })), [t, pickImage, onChange]);

    const stats = useMemo(() => {
        const text = withoutMarks(value).trim();
        return {
            sections: new MarkdownService(value, []).total(),
            words: text ? text.split(/\s+/).length : 0,
        };
    }, [value]);

    const changeMode = (next: Mode) => {
        if (next === mode) return;
        flushRef.current?.();
        setMode(next);
    };

    return (
        // Sin overflow-hidden en este contenedor: anularía el sticky de la barra y de Guardar
        <div className="post-editor rounded-xl border border-md-border bg-mizume-fourthary">
            {/* Barra propia, fija al bajar: información, modo y Guardar. La de Crepe se queda debajo de ella */}
            <div className="sticky top-1 z-30 flex h-12 items-center justify-end gap-2 rounded-t-xl border-b border-md-border bg-mizume-fourthary px-2">
                {(saving || dirty) && <span role="status" className="mr-auto truncate pl-2 text-xs text-md-muted">{saving ? t.saving : t.unsaved}</span>}
                {info}
                <AppSelect label={t.mode} options={MODES.map((id) => ({ value: id, label: t.modes[id] }))} value={mode} onChange={changeMode} size="sm" className="w-32 shrink-0" />
                <button
                    type="button"
                    onClick={onSave}
                    disabled={!dirty || saving}
                    aria-busy={saving}
                    title={t.save}
                    aria-label={t.save}
                    className="size-control-sm flex shrink-0 cursor-pointer items-center justify-center rounded-md bg-btn-success text-btn-success-foreground hover-tint disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <Save className="size-icon" aria-hidden="true" />
                </button>
            </div>

            {mode === 'read' && (
                <div className="min-h-96 bg-mizume-secondary p-6">
                    {value.trim() ? <MarkdownRenderer content={value} /> : <p className="text-sm text-md-muted">{t.empty}</p>}
                </div>
            )}
            {mode === 'preview' && <VisualEditor value={value} onChange={onChange} lang={lang} onPickImage={pickImage} flushRef={flushRef} />}
            {mode === 'code' && (
                <MDEditor
                    value={value}
                    onChange={(val) => onChange(val ?? '')}
                    data-color-mode="dark"
                    height="auto"
                    preview="edit"
                    components={{ preview: (source) => <MarkdownRenderer content={source} /> }}
                    commands={commands}
                />
            )}

            <footer className="flex flex-wrap items-center justify-between gap-2 border-t border-md-border px-4 py-2 text-xs text-md-muted">
                <span>{stats.sections} {stats.sections === 1 ? t.section.toLowerCase() : t.sections} · {stats.words.toLocaleString(lang)} {t.words}</span>
                <div role="group" className="flex flex-wrap gap-1">
                    {tools}
                </div>
            </footer>

            <PostMediaDialog
                lang={lang}
                uploadUrl={uploadUrl}
                isOpen={picking}
                onClose={() => setPicking(false)}
                onInsert={(image) => insertRef.current?.(image)}
            />
        </div>
    );
}
