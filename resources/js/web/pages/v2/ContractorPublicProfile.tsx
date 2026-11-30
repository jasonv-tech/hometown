import type { ReactElement } from 'react';
import { useCallback, useState } from 'react';
import { Eye, Save, X } from 'lucide-react';
import { toast } from 'sonner';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import { BusinessCard, ContactCard, SocialCard, type Update } from '@/web/components/public-profile/EditCards';
import { LivePreview } from '@/web/components/public-profile/LivePreview';
import { saveProfile } from '@/web/components/public-profile/requests';
import { initialProfile, type CompanyProfile } from '@/web/components/public-profile/types';

/** The preview as a sheet from the bottom, on screens too narrow for it beside the form. */
function MobilePreview({ profile, onClose }: { profile: CompanyProfile; onClose: () => void }): ReactElement {
    return (
        <div className="fixed inset-0 z-50 flex items-end justify-center lg:hidden">
            <button
                type="button"
                aria-label="Close preview"
                className="absolute inset-0 bg-black/50"
                onClick={onClose}
            />
            <div className="relative max-h-[85vh] w-full animate-in overflow-y-auto rounded-t-2xl bg-background p-4 pb-8 duration-300 slide-in-from-bottom">
                <div className="mb-4 flex items-center justify-between">
                    <p className="text-sm font-semibold">Profile preview</p>
                    <Button variant="ghost" size="sm" aria-label="Close preview" onClick={onClose}>
                        <X className="h-4 w-4" />
                    </Button>
                </div>
                <LivePreview profile={profile} />
            </div>
        </div>
    );
}

export default function ContractorPublicProfile({ user, profileContext }: PortalPageProps): ReactElement {
    const companyData = usePageProps<Partial<CompanyProfile>>('company-profile', {});

    const [profile, setProfile] = useState<CompanyProfile>(() =>
        initialProfile(companyData, user?.company, user?.email),
    );
    const [saving, setSaving] = useState(false);
    const [showMobilePreview, setShowMobilePreview] = useState(false);

    const update = useCallback<Update>((key, value) => {
        setProfile((prev) => ({ ...prev, [key]: value }));
    }, []);

    const handleSave = async (): Promise<void> => {
        setSaving(true);
        try {
            const result = await saveProfile(profile);
            if (result.ok) toast.success(result.message);
            else toast.error(result.message);
        } catch {
            toast.error('We couldn’t reach the server. Check your connection and try again.');
        } finally {
            setSaving(false);
        }
    };

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-public-profile"
            title="Public page"
            actions={
                <div className="flex gap-2">
                    <Button
                        variant="outline"
                        className="gap-1.5 lg:hidden"
                        onClick={() => {
                            setShowMobilePreview(true);
                        }}
                    >
                        <Eye className="h-4 w-4" />
                        Preview
                    </Button>
                    <Button onClick={() => void handleSave()} disabled={saving} className="gap-1.5">
                        <Save className="h-4 w-4" />
                        {saving ? 'Saving…' : 'Save page'}
                    </Button>
                </div>
            }
        >
            <div className="flex items-start gap-3">
                {/* Left pane: Edit form */}
                <div className="min-w-0 flex-1 space-y-3">
                    <BusinessCard profile={profile} update={update} />
                    <ContactCard profile={profile} update={update} />
                    <SocialCard profile={profile} update={update} />
                </div>

                {/* Right pane: Live preview (desktop) */}
                <div className="sticky top-24 hidden w-[380px] flex-shrink-0 lg:block">
                    <p className="mb-3 flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                        <Eye className="h-3.5 w-3.5" />
                        Live preview
                    </p>
                    <LivePreview profile={profile} />
                </div>
            </div>

            {showMobilePreview ? (
                <MobilePreview
                    profile={profile}
                    onClose={() => {
                        setShowMobilePreview(false);
                    }}
                />
            ) : null}
        </PageShell>
    );
}
