import HeadingSmall from '@/components/heading-small';
import HelpLink from '@/components/help-link';
import { BlocTurtleMessage } from '@/blocs/bloc-turtle';
import { STRIKES_CONSTANTS, STRIKE_SEVERITIES } from '@/constants/strikes-constants';
import { StrikeCounters, StrikeList } from '@/core/desktop/strikes-components';
import { BlogLayout } from '@/layouts/app';
import SettingsLayout from '@/layouts/settings/layout';
import { useLangStore } from '@/store/lang-store';
import { Route, SharedData } from '@/types';
import { StrikesProps } from '@/types/custom/strikes-types';
import { Head, usePage } from '@inertiajs/react';

const CONTACT = 'contacto@mizumeblog.es';

export default function Strikes({ counts, limits, banDays, months, strikes }: StrikesProps) {
    const { auth } = usePage<SharedData>().props;
    const lang = useLangStore((l) => l.lang);
    const T = STRIKES_CONSTANTS[lang];

    const routes: Route[] = [{ label: auth.user.name, url: route('profile.edit') }];

    return (
        <BlogLayout routes={routes}>
            <Head title={T.title} />

            <SettingsLayout>
                <div className="space-y-6 rounded-2xl bg-mizume-fourthary p-4 text-mizume-fourthary-foreground">
                    <HeadingSmall title={T.title} description={`${T.subtitle} ${T.summary(months)}`} />

                    <StrikeCounters counts={counts} limits={limits} banDays={banDays} severities={STRIKE_SEVERITIES} T={T} />

                    {strikes.length > 0 ? (
                        <section aria-labelledby="active-strikes" className="space-y-3">
                            <h2 id="active-strikes" className="text-base font-bold">{T.activeTitle}</h2>
                            <StrikeList strikes={strikes} lang={lang} T={T} />
                        </section>
                    ) : (
                        <BlocTurtleMessage status="smile" text={T.empty} />
                    )}

                    <p className="text-sm">
                        {T.claim}{' '}
                        <a href={`mailto:${CONTACT}`} className="font-semibold underline">{CONTACT}</a>
                        {'. '}
                        <HelpLink href={route('policies.show', 'strikes')} className="font-semibold underline">{T.rules}</HelpLink>
                    </p>
                </div>
            </SettingsLayout>
        </BlogLayout>
    );
}
