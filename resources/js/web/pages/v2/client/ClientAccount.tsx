import type { ReactElement } from 'react';
import { useState } from 'react';
import { Bell, MapPin, Lock, User as UserIcon } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { DeleteAccountCard } from '@/components/shared/DeleteAccountCard';
import { TwoFactorCard } from '@/components/security/TwoFactorCard';
import { NotificationSettingsCard, type NotificationSettings } from '@/components/shared/NotificationSettingsCard';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';
import { usePageProps } from '@/hooks/usePageProps';
import type { ProfileContext, User as PortalUser } from '@/types/user';

// The portal's own user, the same one the page shell takes.
import type { Address } from '@/web/components/client-account/types';
import { ProfileTab } from '@/web/components/client-account/ProfileTab';
import { AddressesTab } from '@/web/components/client-account/AddressesTab';
import { SecurityTab } from '@/web/components/client-account/SecurityTab';

type User = PortalUser;

interface Props {
    user: User | null;
    profileContext: ProfileContext | null;
}

export default function ClientAccount({ user, profileContext }: Props): ReactElement {
    const initialAddresses = usePageProps<Address[]>('addresses', []);
    const focus = usePageProps<string>('focus', '');
    const notificationSettings = usePageProps<NotificationSettings | null>('notificationSettings', null);

    const [tab, setTab] = useState<'profile' | 'addresses' | 'notifications' | 'security'>(() => {
        if (focus === 'address' || focus === 'service_address' || focus === 'zipcode') return 'addresses';
        if (focus === 'notifications') return 'notifications';
        return 'profile';
    });

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-account"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            eyebrow="SETTINGS"
            title="Account"
            subtitle="Your contact details, addresses, notifications and password."
        >
            <Tabs
                value={tab}
                onValueChange={(v) => {
                    setTab(v as typeof tab);
                }}
                className="w-full"
            >
                <TabsList className="w-full justify-start overflow-x-auto sm:w-auto">
                    <TabsTrigger value="profile">
                        <UserIcon className="mr-1 h-4 w-4" /> Profile
                    </TabsTrigger>
                    <TabsTrigger value="addresses">
                        <MapPin className="mr-1 h-4 w-4" /> Addresses
                    </TabsTrigger>
                    <TabsTrigger value="notifications">
                        <Bell className="mr-1 h-4 w-4" /> Notifications
                    </TabsTrigger>
                    <TabsTrigger value="security">
                        <Lock className="mr-1 h-4 w-4" /> Security
                    </TabsTrigger>
                </TabsList>

                <TabsContent value="profile" className="mt-6">
                    {user ? <ProfileTab user={user} initialFocus={focus} /> : null}
                </TabsContent>

                <TabsContent value="addresses" className="mt-6">
                    <AddressesTab initial={initialAddresses} initialFocus={focus} />
                </TabsContent>

                <TabsContent value="notifications" className="mt-6">
                    {notificationSettings && <NotificationSettingsCard initial={notificationSettings} />}
                </TabsContent>

                <TabsContent value="security" className="mt-6 space-y-6">
                    <SecurityTab />
                    <TwoFactorCard />
                    <DeleteAccountCard />
                </TabsContent>
            </Tabs>
        </PageShell>
    );
}
