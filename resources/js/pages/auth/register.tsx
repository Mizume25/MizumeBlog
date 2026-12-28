import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import { AUTH_CONSTANTS, AUTH_PLACEHOLDERS } from '@/constants/auth-constants';
import RequiredMark from '@/components/required-mark';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';
import { useLangStore } from '@/store/lang-store';
import { Route } from '@/types';
import { BlogLayout } from '@/layouts/app';

type RegisterForm = {
    name: string;
    email: string;
    birth_date: string;
    password: string;
    password_confirmation: string;
};

export default function Register() {
    const lang = useLangStore((l) => l.lang);
    const DATA = AUTH_CONSTANTS[lang].register;
    const FIELDS = AUTH_CONSTANTS[lang].fields;

    const { data, setData, post, processing, errors, reset } = useForm<RegisterForm>({
        name: '',
        email: '',
        birth_date: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    const routes: Route[] = [{ label: DATA.breadcrumb, url: route('register') }];

    return (
        <BlogLayout routes={routes} >
            <AuthLayout title={DATA.title} description={DATA.description}>
                <Head title={DATA.title} />
                <div className="mx-auto w-full max-w-md rounded-2xl bg-[#754C22] p-4 shadow-lg sm:p-8 text-white">
                    <form className="flex flex-col gap-6" onSubmit={submit}>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="name">{FIELDS.name}<RequiredMark /></Label>
                                <Input
                                    id="name"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="name"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    disabled={processing}
                                    placeholder={FIELDS.name_placeholder}
                                    className="rounded-xl border-white/20 bg-white/10 text-white placeholder:text-white/50 focus:bg-white/20"
                                />
                                <InputError message={errors.name} className="mt-2 text-red-200" />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">{FIELDS.email}<RequiredMark /></Label>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    tabIndex={2}
                                    autoComplete="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    disabled={processing}
                                    placeholder={AUTH_PLACEHOLDERS.email}
                                    className="rounded-xl border-white/20 bg-white/10 text-white placeholder:text-white/50 focus:bg-white/20"
                                />
                                <InputError message={errors.email} className="text-red-200" />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="birth_date">{FIELDS.birth_date}<RequiredMark /></Label>
                                <Input
                                    id="birth_date"
                                    type="date"
                                    required
                                    tabIndex={2}
                                    autoComplete="bday"
                                    aria-describedby="birth_date_hint"
                                    value={data.birth_date}
                                    onChange={(e) => setData('birth_date', e.target.value)}
                                    disabled={processing}
                                    className="rounded-xl border-white/20 bg-white/10 text-white scheme-dark focus:bg-white/20"
                                />
                                <p id="birth_date_hint" className="text-sm text-white/80">{FIELDS.birth_date_hint}</p>
                                <InputError message={errors.birth_date} className="text-red-200" />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">{FIELDS.password}<RequiredMark /></Label>
                                <Input
                                    id="password"
                                    type="password"
                                    required
                                    tabIndex={3}
                                    autoComplete="new-password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    disabled={processing}
                                    placeholder={FIELDS.password}
                                    className="rounded-xl border-white/20 bg-white/10 text-white placeholder:text-white/50 focus:bg-white/20"
                                />
                                <InputError message={errors.password} className="text-red-200" />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">{FIELDS.password_confirmation}<RequiredMark /></Label>
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    required
                                    tabIndex={4}
                                    autoComplete="new-password"
                                    value={data.password_confirmation}
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                    disabled={processing}
                                    placeholder={FIELDS.password_confirmation}
                                    className="rounded-xl border-white/20 bg-white/10 text-white placeholder:text-white/50 focus:bg-white/20"
                                />
                                <InputError message={errors.password_confirmation} className="text-red-200" />
                            </div>

                            <Button
                                type="submit"
                                className="mt-4 h-12 w-full cursor-pointer rounded-xl bg-white font-bold text-[#754C22] hover-tint"
                                tabIndex={5}
                                disabled={processing}
                            >
                                {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                {DATA.submit}
                            </Button>
                        </div>

                        <div className="text-white/70 text-center text-sm">
                            {DATA.has_account}{' '}
                            <TextLink href={route('login')} className="text-white font-bold" tabIndex={6}>
                                {DATA.login}
                            </TextLink>
                        </div>
                    </form>
                </div>
            </AuthLayout>
        </BlogLayout>
    );
}
