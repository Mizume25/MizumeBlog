/**
 * @fileoverview Banner de cookies propio, traducido (es/en).
 *
 * Sustituye a @whotechs/react-gdpr-cookie-banner, que solo dejaba traducir el título y la descripción.
 * Guarda en la misma clave (lib/analytics) y con la misma forma: lo que ya respondieron sigue valiendo.
 * Rechazar está igual de a mano que aceptar (RGPD). No bloquea la página: es una región, no un modal.
 */
import HelpLink from '@/components/help-link';
import { COOKIE_CONSTANTS } from '@/constants/cookie-constants';
import { COOKIE_SETTINGS_EVENT, hasConsent, readAnalyticsConsent, saveConsent } from '@/lib/analytics';
import { cn } from '@/lib/utils';
import { useLangStore } from '@/store/lang-store';
import { Cookie } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';

/** La primera vez espera un poco, para no tapar la página nada más llegar */
const FIRST_DELAY = 1500;

const BUTTON = 'min-h-control inline-flex items-center justify-center cursor-pointer rounded-md border border-mizume-secondary bg-mizume-secondary px-4 text-sm font-bold text-mizume-secondary-foreground transition hover:brightness-115 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus focus-visible:ring-offset-2';

export function CookieBanner() {
    const T = COOKIE_CONSTANTS[useLangStore((l) => l.lang)];
    const [open, setOpen] = useState(false);
    const [choosing, setChoosing] = useState(false);
    const [analytics, setAnalytics] = useState(false);
    const titleId = useId();
    const regionRef = useRef<HTMLElement>(null);

    useEffect(() => {
        const timer = hasConsent() ? undefined : window.setTimeout(() => setOpen(true), FIRST_DELAY);

        // «Configurar cookies» del pie: lib/analytics ya ha borrado la elección; se pregunta otra vez
        const reopen = () => {
            setAnalytics(readAnalyticsConsent());
            setChoosing(true);
            setOpen(true);
        };
        window.addEventListener(COOKIE_SETTINGS_EVENT, reopen);

        return () => {
            window.clearTimeout(timer);
            window.removeEventListener(COOKIE_SETTINGS_EVENT, reopen);
        };
    }, []);

    // Al abrirlo desde el pie, el foco va al banner: quien navega con teclado lo encuentra
    useEffect(() => {
        if (open && choosing) regionRef.current?.focus();
    }, [open, choosing]);

    const answer = (value: boolean) => {
        saveConsent(value);
        setOpen(false);
        setChoosing(false);
    };

    if (!open) return null;

    return (
        <section
            ref={regionRef}
            tabIndex={-1}
            role="region"
            aria-labelledby={titleId}
            className="fixed inset-x-3 bottom-3 z-[60] mx-auto flex max-w-3xl flex-col gap-4 rounded-2xl border-2 border-mizume-secondary bg-mizume-primary p-panel text-mizume-primary-foreground shadow-2xl outline-none animate-in fade-in slide-in-from-bottom-4 duration-500"
        >
            <div className="flex items-start gap-3">
                <Cookie className="mt-0.5 size-6 shrink-0" aria-hidden="true" />
                <div className="flex flex-col gap-1">
                    <h2 id={titleId} className="text-title-block font-bold">{T.title}</h2>
                    <p className="text-sm">
                        {T.description}{' '}
                        <HelpLink href={route('legality.show', 'cookies')} className="font-bold underline underline-offset-2">{T.policy}</HelpLink>
                    </p>
                </div>
            </div>

            {choosing && (
                <ul className="flex flex-col gap-2">
                    <CookieOption label={T.essential.label} text={T.essential.text} checked disabled note={T.always} />
                    <CookieOption label={T.analytics.label} text={T.analytics.text} checked={analytics} onChange={setAnalytics} />
                </ul>
            )}

            <div className="flex flex-wrap justify-end gap-2">
                {choosing
                    ? <button type="button" onClick={() => answer(analytics)} className={BUTTON}>{T.save}</button>
                    : <button type="button" onClick={() => setChoosing(true)} className={BUTTON}>{T.configure}</button>}
                <button type="button" onClick={() => answer(false)} className={BUTTON}>{T.decline}</button>
                <button type="button" onClick={() => answer(true)} className={BUTTON}>{T.accept}</button>
            </div>
        </section>
    );
}

interface CookieOptionProps {
    label: string;
    text: string;
    checked: boolean;
    disabled?: boolean;
    /** Texto en lugar del interruptor (las necesarias) */
    note?: string;
    onChange?: (value: boolean) => void;
}

/** Un tipo de cookie con su interruptor (role="switch": se anuncia como activado / desactivado) */
function CookieOption({ label, text, checked, disabled = false, note, onChange }: CookieOptionProps) {
    const id = useId();

    return (
        <li className="flex items-center justify-between gap-4 rounded-lg bg-mizume-secondary/10 p-3">
            <div className="flex flex-col">
                <label htmlFor={id} className="text-sm font-bold">{label}</label>
                <span id={`${id}-text`} className="text-xs">{text}</span>
            </div>
            {note && disabled
                ? <span id={id} className="shrink-0 text-xs font-bold">{note}</span>
                : (
                    <button
                        id={id}
                        type="button"
                        role="switch"
                        aria-checked={checked}
                        aria-describedby={`${id}-text`}
                        onClick={() => onChange?.(!checked)}
                        className={cn(
                            'relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-mizume-secondary transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus focus-visible:ring-offset-2',
                            checked ? 'bg-mizume-secondary' : 'bg-transparent',
                        )}
                    >
                        <span
                            aria-hidden="true"
                            className={cn(
                                'inline-block size-4 rounded-full transition-transform',
                                checked ? 'translate-x-5 bg-mizume-secondary-foreground' : 'translate-x-0.5 bg-mizume-secondary',
                            )}
                        />
                    </button>
                )}
        </li>
    );
}
