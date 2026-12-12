import { Head, usePage } from '@inertiajs/react';
import { Route, SharedData } from '@/types';

import AppearanceTabs from '@/components/appearance-tabs';
import HeadingSmall from '@/components/heading-small';


import SettingsLayout from '@/layouts/settings/layout';
import BlogLayout from '@/layouts/app/blog-layout';

export default function Appearance() {
    const { auth } = usePage<SharedData>().props;
    const routes: Route[] = [{ label: auth.user.name, url: route('profile.edit') }];

    return (
        <BlogLayout routes={routes}>
            <Head title="Appearance settings" />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall title="Appearance settings" description="Update your account's appearance settings" />
                    <AppearanceTabs />
                </div>
            </SettingsLayout>
        </BlogLayout>
    );
}
