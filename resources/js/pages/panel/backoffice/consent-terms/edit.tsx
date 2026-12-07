/**
 * panel/backoffice/consent-terms/edit: editar o borrar un término de las condiciones de uso
 */

import { CONSENT_TERM_CONSTANTS, CONSENT_TERM_PAGES } from "@/constants/consent-term-constants"
import ConsentTermForm from "@/core/forms/consent-term-form"
import useConsentTermEdit from "@/hooks/custom/forms/use-consent-term-edit"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { ConsentTermEditRecord } from "@/types/definitions"
import { Head } from "@inertiajs/react"


interface ConsentTermEditProps {
    term: ConsentTermEditRecord,
}


function ConsentTermEdit({ term }: ConsentTermEditProps) {

    const { formRef, processing, handleUpdate, handleDelete } = useConsentTermEdit(term.id)

    const lang = useLangStore((l) => l.lang)

    const DATA = CONSENT_TERM_CONSTANTS[lang]
    const PAGE = CONSENT_TERM_PAGES.edit[lang]

    const routes: Route[] = [
        { label: DATA.routes.backoffice, url: route("panel.backoffice") },
        { label: DATA.routes.accessibility, url: route("panel.backoffice.accessibility") },
        { label: PAGE.head, url: route("panel.backoffice.consent-terms.edit", term.id) },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={PAGE.head} />
            {/* La key monta un formulario nuevo por término: así useForm aplica sus defaultValues */}
            <ConsentTermForm key={term.id} ref={formRef} DATA={DATA} onSubmit={handleUpdate} processing={processing}
                head={PAGE.head} submitLabel={DATA.submit.edit}
                onDelete={() => handleDelete(DATA.delete.title, DATA.delete.text)}
                defaultValues={{
                    context: term.context,
                    body: {
                        es: term.body.es ?? '',
                        en: term.body.en ?? '',
                    },
                    // El input trabaja con texto; el schema lo convierte a número
                    position: term.position.toString(),
                    active: term.active,
                }}
            />
        </BlogLayout>
    )
}

export default ConsentTermEdit
