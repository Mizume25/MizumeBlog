// Components
import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import { AUTH_CONSTANTS, AUTH_PLACEHOLDERS } from '@/constants/auth-constants';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { BlogLayout } from '@/layouts/app';
import AuthLayout from '@/layouts/auth-layout';
import { useLangStore } from '@/store/lang-store';
import { Route } from '@/types';

export default function ForgotPassword({ status }: { status?: string }) {
    const lang = useLangStore((l) => l.lang);
    const DATA = AUTH_CONSTANTS[lang].forgot;
    const FIELDS = AUTH_CONSTANTS[lang].fields;

    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('password.email'));
    };

    const routes: Route[] = [{ label: DATA.title, url: route('password.request') }];

    return (
        <BlogLayout routes={routes}>
            <AuthLayout title={DATA.title} description={DATA.description}>
                <Head title={DATA.title} />

                <div className="mx-auto w-full max-w-md rounded-xl bg-mizume-secondary p-4 sm:p-8 text-mizume-secondary-foreground shadow-lg border border-border/50">
                    {status && <div className="mb-4 text-center text-sm font-medium text-green-300">{status}</div>}

                    <div className="space-y-6">
                        <form onSubmit={submit}>
                            <div className="grid gap-2">
                                <Label htmlFor="email">{FIELDS.email}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="off"
                                    value={data.email}
                                    autoFocus
                                    onChange={(e) => setData('email', e.target.value)}
                                    placeholder={AUTH_PLACEHOLDERS.email}
                                    className="bg-white/10 border-white/20 text-white placeholder:text-white/50 focus:bg-white/20 rounded-2xl"
                                />

                                <InputError message={errors.email} className="text-red-200" />
                            </div>

                            <div className="my-6 flex items-center justify-start">
                                <Button type="submit" className="w-full bg-white text-[#754C22] hover:bg-white/90 font-bold h-12 cursor-pointer" disabled={processing}>
                                    {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                    {DATA.submit}
                                </Button>
                            </div>
                        </form>

                        <div className="text-white/70 space-x-1 text-center text-sm">
                            <span>{DATA.return_to}</span>
                            <TextLink href={route('login')} className="text-white font-bold">{DATA.login}</TextLink>
                        </div>
                    </div>
                </div>
            </AuthLayout>
        </BlogLayout>
    );
}
