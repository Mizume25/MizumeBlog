/**
 * @fileoverview Condiciones que el formulario debe pedir (ver terminos_de_aceptacion en CLAUDE.md)
 */

import { withConsent, zConsent } from "@/lib/schema-messages";
import { zodResolver } from "@hookform/resolvers/zod";
import { usePage } from "@inertiajs/react";
import { useMemo } from "react";
import type { Resolver } from "react-hook-form";
import { z } from "zod";

/** Término tal como lo envía ConsentTerm::forForm(): body ya en el idioma activo */
export interface ConsentTerm {
    id: number
    body: string
}

/** Props de SharesConsentTerms (communityTermsProps / postTermsProps) */
interface ConsentPageProps {
    consentTerms?: ConsentTerm[]
    /** Solo en work / author / tag / imagen. En post no llega: se piden siempre */
    needsCommunityTerms?: boolean
}

/**
 * Lee las condiciones de la página y devuelve:
 * - `terms`: los que hay que pintar. Vacío si ya aceptó la versión vigente (no se pinta nada).
 * - `resolver`: el schema del formulario con accept_terms obligatorio para esos términos.
 *
 * Si las props cambian (p. ej. en manage de tags, tras aceptar con el primer envío),
 * el resolver se recalcula y react-hook-form usa siempre el último.
 */
export default function useConsentTerms<S extends z.ZodObject<{ accept_terms: ReturnType<typeof zConsent> }>>(schema: S) {
    const { consentTerms, needsCommunityTerms = true } = usePage<ConsentPageProps & Record<string, unknown>>().props

    const terms = useMemo(
        () => (needsCommunityTerms ? consentTerms ?? [] : []),
        [consentTerms, needsCommunityTerms],
    )

    // Con S genérico zodResolver solo ve la restricción: se tipa con los tipos reales del schema
    const resolver = useMemo(
        () => zodResolver(withConsent(schema, terms.map((t) => t.id))) as unknown as Resolver<z.input<S>, unknown, z.output<S>>,
        [schema, terms],
    )

    return { terms, resolver }
}
