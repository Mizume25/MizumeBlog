import ReactMarkdown from 'react-markdown';
import remarkGfm from 'remark-gfm';
import type { Components } from 'react-markdown';
import React from 'react';
import rehypeSlug from 'rehype-slug';
import remarkHeadingId from 'remark-heading-id';
import remarkMath from 'remark-math';
import rehypeMathjax from 'rehype-mathjax';
import remarkPostLayout from '@/lib/remark-post-layout';
import remarkLineBreaks from '@/lib/remark-line-breaks';
import 'katex/dist/katex.min.css';

interface MarkdownRendererProps {
  content: string;
  className?: string;
  onSectionChange?: (id: string) => void;
  selectedId?: string | null;
}

const ALIGN_CLASSES = {
  left: 'text-left [&_img]:ml-0',
  center: 'text-center',
  right: 'text-right [&_img]:mr-0',
};

/** Salto a un apartado: a mano, porque el del navegador falla si el id lleva tildes («#24-notificación») */
const goToHeading = (e: React.MouseEvent, href: string) => {
  const heading = document.getElementById(decodeURIComponent(href.slice(1)));
  if (!heading) return;

  e.preventDefault();
  heading.scrollIntoView({ block: 'start' });
};

const components: Components = {
  // ── Headings ──────────────────────────────────────────────────────────────
  h1: ({ children }) => (
    <h1 className="text-3xl font-bold text-mizume-secondary-foreground px-5 border-b border-md-accent/40 pb-4 mb-8 mt-10 drop-shadow-[2px_2px_4px_rgba(0,0,0,0.8)] [text-shadow:_2px_2px_4px_rgba(0,0,0,0.8),_0_0_10px_rgba(0,0,0,0.5)]">
      {children}
    </h1>
  ),

  h2: ({ children, ...props }) => (
    <h2
      {...props}
      className="scroll-mt-24 text-sm sm:text-base md:text-lg font-bold text-mizume-secondary-foreground mb-2 mx-2 sm:mx-4 md:mx-7 my-4 sm:my-6 md:my-7 px-3 sm:px-5 uppercase tracking-wide drop-shadow-[2px_2px_4px_rgba(0,0,0,0.8)] [text-shadow:_2px_2px_4px_rgba(0,0,0,0.8),_0_0_10px_rgba(0,0,0,0.5)] border-b-2 border-md-accent/60"
    >
      {children}
    </h2>
  ),

  // id de rehype-slug: destino de los enlaces internos ([texto](#24-título))
  h3: ({ id, children }) => (
    <h3 id={id} className="scroll-mt-24 text-sm sm:text-base md:text-lg font-bold text-md-accent mb-2 mx-2 sm:mx-4 md:mx-7 my-4 sm:my-6 md:my-7 px-3 sm:px-5 uppercase tracking-wide drop-shadow-[2px_2px_4px_rgba(0,0,0,0.8)] [text-shadow:_2px_2px_4px_rgba(0,0,0,0.8),_0_0_10px_rgba(0,0,0,0.5)] border-b-2 border-md-accent/60">
      - {children}
    </h3>
  ),

  h4: ({ id, children }) => (
    <h4 id={id} className="scroll-mt-24 text-base font-semibold text-md-muted mb-2 mt-6 px-5 uppercase tracking-wider">
      {children}
    </h4>
  ),

  h5: ({ children, ...props }) => (
    <h5 {...props} className="text-sm font-semibold text-md-accent mb-2 mt-5 px-5 uppercase tracking-wider">
      {children}
    </h5>
  ),

  h6: ({ children, ...props }) => (
    <h6 {...props} className="text-xs font-semibold text-md-muted italic mb-2 mt-4 px-5 uppercase tracking-widest">
      {children}
    </h6>
  ),

  // ── Párrafo ───────────────────────────────────────────────────────────────
  // data-align: Texto {align=center} (remark-post-layout). La imagen del párrafo se alinea con él
  p: ({ children, ...props }) => {
    const align = (props as { 'data-align'?: keyof typeof ALIGN_CLASSES })['data-align'];

    return (
      <p className={`text-md-text leading-[1.8] mb-8 px-3 md:px-6 [text-shadow:_1px_1px_2px_rgba(0,0,0,0.6)] ${align ? ALIGN_CLASSES[align] : 'text-justify'}`}>
        {children}
      </p>
    );
  },

  // ── Blockquote → recuadro destacado ───────────────────────────────────────
  blockquote: ({ children }) => (
    <div className="bg-md-surface p-6 rounded-lg border-t border-md-border my-6">
      <div className="text-md-muted italic leading-relaxed [&>p]:mb-0">
        {children}
      </div>
    </div>
  ),

  // ── Tabla ─────────────────────────────────────────────────────────────────
  table: ({ children }) => (
    <div className="overflow-x-auto my-8 text-center">
      <table className="mx-auto w-full wrap-break-word max-w-2xl border-collapse rounded-lg overflow-hidden shadow-2xl border border-md-border text-md-text">
        {children}
      </table>
    </div>
  ),

  thead: ({ children }) => (
    <thead>{children}</thead>
  ),

  tbody: ({ children }) => (
    <tbody className="bg-md-surface backdrop-blur-sm">{children}</tbody>
  ),

  tr: ({ children }) => (
    <tr className="border-b border-md-border hover:bg-md-accent/10 transition-colors">
      {children}
    </tr>
  ),

  th: ({ children }) => (
    <th className="text-center py-4 px-6 bg-mizume-fourthary text-mizume-fourthary-foreground uppercase text-xs tracking-widest font-bold text-left border-b border-md-border drop-shadow-[2px_2px_4px_rgba(0,0,0,0.8)] [text-shadow:_2px_2px_4px_rgba(0,0,0,0.8),_0_0_10px_rgba(0,0,0,0.5)]">
      {children}
    </th>
  ),

  td: ({ children }) => (
    <td className="py-4 px-6 font-medium text-md-accent first:text-md-accent [&:not(:first-child)]:text-md-muted [&:not(:first-child)]:italic">
      {children}
    </td>
  ),

  // ── Imagen ────────────────────────────────────────────────────────────────
  // data-width: ![alt](url){width=50%}. En móvil no baja de 10rem: un 25 % sería ilegible
  img: ({ src, alt, ...props }) => {
    const width = (props as { 'data-width'?: string })['data-width'];

    return (
      <img
        src={src}
        alt={alt ?? ''}
        loading="lazy" // <-- Implementación de Lazy Load nativo
        className="mx-auto my-6 rounded-lg block max-w-full"
        style={width ? { width: `${width}%`, minWidth: 'min(100%, 10rem)' } : undefined}
      />
    );
  },

  // ── Listas ────────────────────────────────────────────────────────────────
  ul: ({ children }) => (
    <ul className="list-disc list-outside text-md-text space-y-4 mb-8 ml-10 mr-6">
      {children}
    </ul>
  ),

  ol: ({ children }) => (
    <ol className="list-decimal list-outside text-md-text space-y-4 mb-8 ml-10 mr-6">
      {children}
    </ol>
  ),

  li: ({ children }) => (
    <li className="text-md-text leading-relaxed">
      {children}
    </li>
  ),

  // ── Código inline ─────────────────────────────────────────────────────────
  code: ({ children, className }) => {
    const isBlock = className?.includes('language-');
    if (isBlock) {
      return (
        <code className={`${className} block`}>
          {children}
        </code>
      );
    }
    return (
      <code className="bg-md-surface text-md-accent px-1.5 py-0.5 rounded text-sm font-mono border border-md-border">
        {children}
      </code>
    );
  },

  // ── Bloque de código ──────────────────────────────────────────────────────
  pre: ({ children }) => (
    <pre className="bg-md-surface border border-md-border rounded-lg p-4 my-6 overflow-x-auto text-sm font-mono text-md-text">
      {children}
    </pre>
  ),

  // ── Separador horizontal ──────────────────────────────────────────────────
  hr: () => (
    <hr className="border-none border-t border-md-border " />
  ),

  // ── Negrita y cursiva ─────────────────────────────────────────────────────
  strong: ({ children }) => (
    <strong className="text-mizume-secondary-foreground font-semibold">{children}</strong>
  ),

  em: ({ children }) => (
    <em className="text-md-muted italic">{children}</em>
  ),

  // ── Enlace ────────────────────────────────────────────────────────────────
  a: ({ href, children }) => (
    <a
      href={href}
      // Un enlace a otro apartado de esta página no abre pestaña nueva
      {...(href?.startsWith('#') ? { onClick: (e: React.MouseEvent) => goToHeading(e, href) } : { target: '_blank', rel: 'noopener noreferrer' })}
      className="text-md-accent underline underline-offset-2 hover:text-mizume-secondary-foreground transition-colors"
    >
      {children}
    </a>
  ),
};

export default function MarkdownRenderer({ content, className = '', selectedId }: MarkdownRendererProps) {

  React.useEffect(() => {
    if (!selectedId) return;
    document.getElementById(selectedId)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }, [selectedId]);





  return (
    <div className={`prose-custom max-w-none wrap-anywhere ${className}`}>
      <style>{`mjx-container { color: var(--md-text); }`}</style>
      <ReactMarkdown
        remarkPlugins={[remarkGfm, remarkHeadingId, remarkMath, remarkPostLayout, remarkLineBreaks]}
        rehypePlugins={[rehypeSlug, rehypeMathjax]}
        components={components}
      
      >
        {content}
      </ReactMarkdown>
    </div>
  );
}