import { cn } from "@/lib/utils"

/** Caja de acceso, registro y contraseñas */
export default function AuthPanel({ className, ...props }: React.ComponentProps<"div">) {
    return <div className={cn("mx-auto w-full max-w-md rounded-xl border border-border/50 bg-mizume-secondary p-panel text-mizume-secondary-foreground shadow-lg", className)} {...props} />
}
