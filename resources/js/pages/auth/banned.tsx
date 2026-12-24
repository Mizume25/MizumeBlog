import { Head, Link } from '@inertiajs/react';
import { Ban } from 'lucide-react';

import { AUTH_CONSTANTS } from '@/constants/auth-constants';
import { BlogLayout } from '@/layouts/app';
import AuthLayout from '@/layouts/auth-layout';
import { useLangStore } from '@/store/lang-store';
import { Route } from '@/types';
import { BannedProps } from '@/types/custom/strikes-types';

export default function Banned({ ban, contact }: BannedProps) {
    const lang = useLangStore((l) => l.lang);
    const DATA = AUTH_CONSTANTS[lang].banned;

    // Fecha y hora en el idioma activo
    const until = ban.until
        ? new Date(ban.until).toLocaleString(lang, { dateStyle: 'long', timeStyle: 'short' })
        : null;

    const routes: Route[] = [{ label: DATA.title, url: '/' }];

    return (
        <BlogLayout routes={routes}>
            <AuthLayout title={DATA.title} description="">
                <Head title={DATA.title} />

                <div className="w-full rounded-xl border border-border/50 bg-mizume-secondary p-4 text-center text-mizume-secondary-foreground shadow-lg sm:p-8">
                    <Ban className="mx-auto mb-4 h-12 w-12 text-btn-danger" aria-hidden />

                    <h2 className="mb-2 text-xl font-bold">{DATA.heading}</h2>

                    <p role="status" className="mb-2 break-words text-sm font-semibold">
                        {ban.permanent || !until ? DATA.permanent : DATA.temporary(until)}
                    </p>
                    <p className="mb-2 text-sm">{ban.reason ? DATA.manual : DATA.automatic}</p>
                    {ban.reason && (
                        <p className="mb-2 whitespace-pre-line text-sm wrap-anywhere">
                            <strong>{DATA.reason}:</strong> {ban.reason}
                        </p>
                    )}
                    <p className="mb-6 break-words text-sm">
                        {DATA.appeal}{' '}
                        <a href={`mailto:${contact}`} className="font-semibold underline">{contact}</a>
                    </p>

                    <Link href="/" className="inline-block rounded-full bg-btn-success px-4 py-2 text-sm font-bold text-btn-success-foreground">
                        {DATA.home}
                    </Link>
                    <p className="mt-2 text-xs">{DATA.homeNote}</p>
                </div>
            </AuthLayout>
        </BlogLayout>
    );
}
