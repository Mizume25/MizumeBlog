/**
 * @fileoverview «Contenido no disponible para tu edad» (403): enlace directo a una obra, post o autor para adultos
 * sin edad para verlo (AdultContentRestricted). No recibe título, portada ni sinopsis de lo que se pidió.
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { AdultMeta } from "@/blocs/bloc-adult-content"
import { DATA_ADULT_CONTENT } from "@/constants/adult-content-constants"
import { BlogLayout } from "@/layouts/app"
import { cn } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { AdultAccess, Route } from "@/types"
import { Head, Link } from "@inertiajs/react"

const LINK = "inline-flex items-center rounded-lg px-4 py-2 font-semibold outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

export default function AgeRestricted({ access }: { access: AdultAccess }) {
    const lang = useLangStore((l) => l.lang)
    const DATA = DATA_ADULT_CONTENT[lang].page
    const ACTIONS = DATA_ADULT_CONTENT[lang].actions

    const routes: Route[] = [{ label: DATA.head, url: route("main") }]

    const text = access === "guest" || access === "missing" || access === "minor" ? DATA[access] : DATA.disabled

    return (
        <BlogLayout routes={routes}>
            <Head title={DATA.head} />
            <AdultMeta adult />

            <section className="mx-auto flex w-full max-w-2xl flex-col items-center gap-4 rounded-2xl bg-mizume-primary p-6 text-center text-mizume-primary-foreground">
                <h1 className="title text-title-page">{DATA.title}</h1>
                <BlocTurtleMessage status="dead" text={text} className="p-0" textClassName="text-base opacity-100" />

                <div className="flex flex-wrap justify-center gap-2">
                    {access === "guest" && (
                        <>
                            <Link href={route("register")} className={cn(LINK, "bg-btn-success text-btn-success-foreground")}>{ACTIONS.register}</Link>
                            <Link href={route("login")} className={cn(LINK, "bg-btn-info text-btn-info-foreground")}>{ACTIONS.login}</Link>
                        </>
                    )}
                    {access === "missing" && (
                        <Link href={route("profile.edit")} className={cn(LINK, "bg-btn-info text-btn-info-foreground")}>{ACTIONS.complete}</Link>
                    )}
                    <Link href={route("main")} className={cn(LINK, "bg-mizume-secondary text-mizume-secondary-foreground")}>{DATA.back}</Link>
                </div>
            </section>
        </BlogLayout>
    )
}
