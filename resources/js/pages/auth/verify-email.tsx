// Components
import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle, MailCheck } from 'lucide-react';
import { FormEventHandler } from 'react';

import { AUTH_CONSTANTS } from '@/constants/auth-constants';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { BlogLayout } from '@/layouts/app';
import AuthLayout from '@/layouts/auth-layout';
import { useLangStore } from '@/store/lang-store';
import { Route } from '@/types';

export default function VerifyEmail({ status }: { status?: string }) {
    const lang = useLangStore((l) => l.lang);
    const DATA = AUTH_CONSTANTS[lang].verify;

    const { post, processing } = useForm({});

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('verification.send'));
    };

    const routes: Route[] = [{ label: DATA.title, url: route('verification.notice') }];

    return (
        <BlogLayout routes={routes}>
            <AuthLayout title={DATA.title} description="">
                <Head title={DATA.title} />

                {/* La misma tarjeta marrón que el resto de vistas de auth */}
                <div className="w-full rounded-xl border border-border/50 bg-mizume-secondary p-4 text-center text-mizume-secondary-foreground shadow-lg sm:p-8">

                    <MailCheck className="mx-auto mb-4 h-12 w-12 text-green-400" />

                    <h2 className="mb-2 text-xl font-bold text-white">{DATA.heading}</h2>
                    <p className="mb-6 text-sm opacity-85">
                        {DATA.text}
                    </p>

                    {status === 'verification-link-sent' && (
                        <div role="status" className="mb-4 rounded-lg bg-green-500/15 p-3 text-sm font-medium text-green-300">
                            {DATA.sent}
                        </div>
                    )}

                    <form onSubmit={submit} className="space-y-4">
                        <Button type="submit" disabled={processing} variant="secondary" className="w-full">
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            {DATA.submit}
                        </Button>

                        <TextLink href={route('logout')} method="post" className="mx-auto block text-sm text-current opacity-80">
                            {DATA.logout}
                        </TextLink>
                    </form>
                </div>

            </AuthLayout>
        </BlogLayout>
    );
}