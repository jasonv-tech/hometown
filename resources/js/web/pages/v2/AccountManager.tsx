import type { ReactElement } from 'react';
import { useState } from 'react';
import { Bell, Building2, Lock, User as UserIcon, Wrench } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { TwoFactorCard } from '@/components/security/TwoFactorCard';
import { Card, CardContent } from '@/components/ui/card';
import { DeleteAccountCard } from '@/components/shared/DeleteAccountCard';
import { NotificationSettingsCard, type NotificationSettings } from '@/components/shared/NotificationSettingsCard';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';
import { Button } from '@/components/ui/button';
import { usePageProps } from '@/hooks/usePageProps';
import type { User, ProfileContext } from '@/types/user';

import type { Skill, Equipment, Specialty, Company } from '@/web/components/account/types';
import { CompanyForm } from '@/web/components/account/CompanyForm';
import { ProfileForm } from '@/web/components/account/ProfileForm';
import { SecurityForm } from '@/web/components/account/SecurityForm';
import { SkillsPanel } from '@/web/components/account/SkillsPanel';
import { EquipmentPanel } from '@/web/components/account/EquipmentPanel';

interface Props {
    user: User | null;
    profileContext: ProfileContext | null;
}

type AccountTab = 'company' | 'profile' | 'notifications' | 'security' | 'skills';

function tabFromFocus(focus: string, hasCompany: boolean): AccountTab {
    if (['first_name', 'last_name', 'phone', 'email', 'profile'].includes(focus)) return 'profile';
    if (['services', 'primary_specialty', 'business_name', 'service_area', 'company'].includes(focus)) return 'company';
    if (['skills', 'equipment'].includes(focus)) return 'skills';
    if (['password', 'security'].includes(focus)) return 'security';
    if (focus === 'notifications') return 'notifications';
    return hasCompany ? 'profile' : 'company';
}

function FinishCompany({ onOpen }: { onOpen: () => void }): ReactElement {
    return (
        <Card className="mb-6 border-foreground/25 bg-muted">
            <CardContent className="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex items-start gap-3">
                    <Building2 className="mt-0.5 h-5 w-5 text-foreground" />
                    <div>
                        <p className="text-sm font-semibold text-foreground">Finish setting up your company</p>
                        <p className="text-xs text-muted-foreground">
                            Analytics, Invoices, Earnings and Reviews will unlock as soon as you save it.
                        </p>
                    </div>
                </div>
                <Button size="sm" onClick={onOpen}>
                    Complete now
                </Button>
            </CardContent>
        </Card>
    );
}

function AccountTabs(): ReactElement {
    return (
        <TabsList className="w-full justify-start overflow-x-auto sm:w-auto">
            <TabsTrigger value="company">
                <Building2 className="h-4 w-4" />
                Company
            </TabsTrigger>
            <TabsTrigger value="profile">
                <UserIcon className="h-4 w-4" />
                Profile
            </TabsTrigger>
            <TabsTrigger value="notifications">
                <Bell className="h-4 w-4" />
                Notifications
            </TabsTrigger>
            <TabsTrigger value="security">
                <Lock className="h-4 w-4" />
                Security
            </TabsTrigger>
            <TabsTrigger value="skills">
                <Wrench className="h-4 w-4" />
                Skills & equipment
            </TabsTrigger>
        </TabsList>
    );
}

export default function AccountManagerV2({ user, profileContext }: Props): ReactElement {
    const initialSkills = usePageProps<Skill[]>('skills', []);
    const initialEquipment = usePageProps<Equipment[]>('equipment', []);
    const initialCompany = usePageProps<Company | null>('company', null);
    const specialties = usePageProps<Specialty[]>('specialties', []);
    const focus = usePageProps<string>('focus', '');
    const notificationSettings = usePageProps<NotificationSettings | null>('notificationSettings', null);

    const [tab, setTab] = useState<AccountTab>(() => tabFromFocus(focus, !!initialCompany));
    const [company, setCompany] = useState<Company | null>(initialCompany);
    const [skills, setSkills] = useState<Skill[]>(initialSkills);
    const [equipment, setEquipment] = useState<Equipment[]>(initialEquipment);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="account-manager"
            eyebrow="SETTINGS"
            title="Account"
            subtitle="Company, profile, notifications, security, skills and equipment."
        >
            {!company && tab !== 'company' && (
                <FinishCompany
                    onOpen={() => {
                        setTab('company');
                    }}
                />
            )}

            <Tabs
                value={tab}
                onValueChange={(v) => {
                    setTab(v as typeof tab);
                }}
            >
                <AccountTabs />

                <TabsContent value="company" className="mt-6">
                    <CompanyForm
                        company={company}
                        specialties={specialties}
                        initialFocus={focus}
                        onSaved={setCompany}
                    />
                </TabsContent>

                <TabsContent value="profile" className="mt-6">
                    <ProfileForm user={user} initialFocus={focus} />
                </TabsContent>

                <TabsContent value="notifications" className="mt-6">
                    {notificationSettings && <NotificationSettingsCard initial={notificationSettings} />}
                </TabsContent>

                <TabsContent value="security" className="mt-6 space-y-6">
                    <SecurityForm />
                    <TwoFactorCard />
                    <DeleteAccountCard asPro />
                </TabsContent>

                <TabsContent value="skills" className="mt-6 space-y-3">
                    <SkillsPanel skills={skills} onChange={setSkills} />
                    <EquipmentPanel equipment={equipment} onChange={setEquipment} />
                </TabsContent>
            </Tabs>
        </PageShell>
    );
}
