/**
 * panel/backoffice/consent-terms/create: nuevo término de las condiciones de uso
 */

import { CONSENT_TERM_CONSTANTS, CONSENT_TERM_PAGES } from "@/constants/consent-term-constants"
import ConsentTermForm from "@/core/forms/consent-term-form"
import useConsentTermCreate from "@/hooks/custom/forms/use-consent-term-create"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { Head } from "@inertiajs/react"


function ConsentTermCreate() {

    // Envío: el hook guarda el ref del formulario, el estado de carga y el handler
    const { formRef, processing, handleCreate } = useConsentTermCreate()

    const lang = useLangStore((l) => l.lang)

    const DATA = CONSENT_TERM_CONSTANTS[lang]
    const PAGE = CONSENT_TERM_PAGES.create[lang]

    const routes: Route[] = [
        { label: DATA.routes.backoffice, url: route("panel.backoffice") },
        { label: DATA.routes.accessibility, url: route("panel.backoffice.accessibility") },
        { label: PAGE.head, url: route("panel.backoffice.consent-terms.create") },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={PAGE.head} />
            <ConsentTermForm ref={formRef} DATA={DATA} onSubmit={handleCreate} processing={processing}
                head={PAGE.head} submitLabel={DATA.submit.create}
            />
        </BlogLayout>
    )
}

export default ConsentTermCreate
