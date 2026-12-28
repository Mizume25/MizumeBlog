/**
 * @fileoverview Componentes de credits/index: aviso, rejilla y tarjeta
 */
import HelpLink from "@/components/help-link"
import { CREDITS, DATA_CREDITS_INDEX_TYPE } from "@/constants/credits-index-constants"
import { ExternalLink, Info } from "lucide-react"

const FOCUS = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/** Deja claro que son menciones, no patrocinios */
export const CreditsNotice = ({ notice }: { notice: DATA_CREDITS_INDEX_TYPE["notice"] }) => (
    <aside className="flex items-start gap-3 rounded-2xl bg-card p-4 text-card-foreground sm:p-5">
        <Info aria-hidden className="mt-0.5 size-icon-lg shrink-0" />
        <div className="min-w-0 space-y-1 text-sm leading-relaxed">
            <h2 className="text-base font-extrabold">{notice.title}</h2>
            <p>{notice.text}</p>
            <HelpLink href={route("legality.show", "service-api")} className={`inline-block rounded font-bold underline underline-offset-2 hover-tint ${FOCUS}`}>
                {notice.link}
            </HelpLink>
            {/* Lo genera `npm run build` (vite.config, build.license) */}
            <a href="/build/licenses.md" target="_blank" rel="noopener noreferrer" className={`block w-fit rounded font-bold underline underline-offset-2 hover-tint ${FOCUS}`}>
                {notice.licenses}
            </a>
        </div>
    </aside>
)

export const CreditsGrid = ({ data }: { data: DATA_CREDITS_INDEX_TYPE }) => (
    <ul className="grid list-none grid-cols-1 gap-4 rounded-2xl bg-mizume-fourthary p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-3 xl:grid-cols-4">
        {CREDITS.map(({ id, name, url, icon: Icon }) => (
            <li key={id}>
                {/* Toda la tarjeta es el enlace */}
                <a
                    href={url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className={`flex h-full flex-col gap-3 rounded-2xl border-2 border-transparent bg-card p-5 text-card-foreground transition duration-300 ease-out hover:border-mizume-tertiary hover:shadow-xl motion-safe:hover:-translate-y-1 motion-reduce:transition-none ${FOCUS}`}
                >
                    <span className="flex items-center gap-3">
                        <span className="shrink-0 rounded-full bg-card-muted p-3 text-card-muted-foreground">
                            <Icon aria-hidden className="size-6" />
                        </span>
                        <span className="min-w-0">
                            <strong className="block break-words text-lg font-extrabold leading-tight">{name}</strong>
                            <span className="block text-xs font-semibold">{data.items[id].role}</span>
                        </span>
                    </span>
                    <span className="text-sm leading-relaxed">{data.items[id].text}</span>
                    <span className="mt-auto flex items-center gap-2 border-t border-current/15 pt-3 text-sm font-bold">
                        <ExternalLink aria-hidden className="size-icon shrink-0" />
                        {data.visit}
                        <span className="sr-only">{data.newTab}</span>
                    </span>
                </a>
            </li>
        ))}
    </ul>
)
