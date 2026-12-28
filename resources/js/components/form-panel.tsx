import { cn } from "@/lib/utils"

/** Caja de los formularios y paneles a página completa */
export default function FormPanel({ className, ...props }: React.ComponentProps<"div">) {
    return <div className={cn("mx-auto h-full w-full max-w-page rounded-2xl border border-border/50 bg-secondary p-panel text-secondary-foreground shadow-lg", className)} {...props} />
}
