import { COMMENTS_DATA } from '@/constants/comments-constants'
import HelpLink from '@/components/help-link';
import { useLangStore } from '@/store/lang-store'
import { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import React, { useState } from 'react';
import ComentProfile from './ComentProfile';

interface ComentFormProps {
    onCreate: (body: string, parent_id?: number | null) => Promise<void>
}

function ComentForm({ onCreate }: ComentFormProps) {
    const { auth } = usePage<SharedData>().props;
    const lang = useLangStore((l) => l.lang);
    const DATA = COMMENTS_DATA[lang];

    const [body, setBody] = useState('');
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setProcessing(true);
        setError(null);
        try {
            await onCreate(body);
            setBody('');
        } catch (err) {
            // Mensaje de validación de Laravel (422) u otro error
            setError((err as Error).message);
        } finally {
            setProcessing(false);
        }
    };

    return (
        <>
            {auth?.user ? (
                <form className="mt-8 space-y-4" onSubmit={handleSubmit}>
                    <div className="flex items-start gap-4">
                        <ComentProfile avatar={auth.user.avatar} />
                        <div className="flex-grow space-y-3">
                            <textarea
                                aria-label={DATA.title}
                                value={body} // Vinculamos el valor
                                onChange={(e) => setBody(e.target.value)} // Actualizamos el estado
                                placeholder={DATA.placeholder(auth.user.name)}
                                className="min-h-25 w-full rounded-md border border-card-border bg-input p-3 text-header-foreground placeholder:text-input-placeholder focus:ring-2 focus:ring-input-focus focus:outline-none"
                            ></textarea>

                            {/* Mostrar errores de validación de Laravel si existen */}
                            {error && <div className="text-sm text-destructive">{error}</div>}

                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <HelpLink
                                    href={route('policies.show', 'comments')}
                                    className="rounded text-sm underline underline-offset-2 opacity-85 hover:opacity-100 hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                                >
                                    {DATA.rules}
                                </HelpLink>
                                <button
                                    disabled={processing}
                                    type="submit"
                                    className="min-h-control inline-flex items-center justify-center cursor-pointer rounded-md bg-card-header px-6 font-bold text-card-header-foreground shadow-lg transition-all duration-200 hover:bg-card-muted active:scale-95 disabled:opacity-50"
                                >
                                    {processing ? DATA.actions.publishing : DATA.actions.publish}
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            ) : (
                <div className="flex items-start gap-4 opacity-80">
                    <div className="flex-grow rounded-md border border-dashed border-card-border bg-input/50 p-6 text-center">
                        {/* Navega: es un enlace, no un botón */}
                        <Link
                            href={route('register')}
                            className="min-h-control inline-flex items-center justify-center cursor-pointer rounded-md bg-card-header px-8 font-bold text-card-header-foreground shadow-lg transition-all hover:bg-card-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                        >
                            {DATA.register}
                        </Link>
                    </div>
                </div>
            )}
        </>
    );
}

export default ComentForm;
