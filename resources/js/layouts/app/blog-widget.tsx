import { type DATA_MAIN } from '@/constants/main-constants'
import { Link } from '@inertiajs/react'
import { BookBookmark, UserCircle2, TurtleIcon } from 'lucide-react';

type WidgetType = "author" | "work" | "post"

interface BlogWidgetProps {
  variant: WidgetType,
  content: DATA_MAIN,
}

const FALLBACK = { Icon: TurtleIcon, label: "Not Found", url: "/" }

function BlogWidget({ variant, content }: BlogWidgetProps) {

  const VARIANTS = {
  author: { Icon: UserCircle2, label: content.widget.authors , url: route("authors.index")},
  post: { Icon: TurtleIcon, label: content.widget.posts , url: route("community")},
  work: { Icon: BookBookmark, label: content.widget.work, url: route("works.index") },
} as const

  const { Icon, label, url } = VARIANTS[variant as keyof typeof VARIANTS] ?? FALLBACK

  return (
    // Un enlace de verdad: se llega con el teclado y se abre con Enter (o en otra pestaña)
    <Link
      href={url}
      className="group @container flex aspect-square items-center justify-center rounded-xl bg-mizume-secondary p-2 transition-colors duration-500 ease-in-out hover:bg-mizume-primary focus-visible:bg-mizume-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus sm:p-4 lg:aspect-video animate__fadeIn"
    >
      <span className="flex flex-col items-center justify-center gap-1 transition-transform duration-300 group-hover:scale-110 group-focus-visible:scale-110">
        <Icon className="size-[42cqw] max-h-36 max-w-36 text-mizume-tertiary" aria-hidden="true" />
        {/* Blanco con sombra sobre el marrón; al pasar a crema (hover / foco), el color de ese fondo */}
        <span className="text-center text-xl leading-tight @max-[11rem]:text-base tracking-tight text-white [text-shadow:2px_2px_4px_rgba(0,0,0,0.8)] group-hover:text-mizume-primary-foreground group-hover:[text-shadow:none] group-focus-visible:text-mizume-primary-foreground group-focus-visible:[text-shadow:none]">
          {label}
        </span>
      </span>
    </Link>
  )
}

export default BlogWidget