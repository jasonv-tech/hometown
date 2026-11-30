import type { ReactElement, ReactNode } from 'react';
import { useState } from 'react';
import { Menu, X, MessageSquare, AlertCircle } from 'lucide-react';
import ProfileSwitchToggle from '@/components/ProfileSwitchToggle';
import BecomeContractorButton from '@/components/BecomeContractorButton';
import type { User, ProfileContext } from '@/types/user';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';
import { clientNavItems, contractorNavItems } from './portal/navItems';
import { DesktopLinks, LogoutForm, MobileDrawer } from './portal/PortalNav';

interface PortalLayoutProps {
    children: ReactNode;
    user: User | null;
    profileContext: ProfileContext | null;
    currentPage?: string;
    fullWidth?: boolean;
}

/** Moves the person to their other profile; the server says where that profile starts. */
function useProfileSwitch() {
    const [switching, setSwitching] = useState(false);
    const switchTo = async (profile: string): Promise<void> => {
        setSwitching(true);
        try {
            const response = await fetch('/portal/profile/switch', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    Accept: 'application/json',
                },
                body: JSON.stringify({ profile }),
            });
            const data = await readJsonOrNull<{ success?: boolean; redirect?: string }>(response);
            if (data?.success && data.redirect) window.location.href = data.redirect;
        } catch {
            // Nothing changed: the toggle stays where it was and can be tried again.
        } finally {
            setSwitching(false);
        }
    };
    return { switching, switchTo };
}

interface ActionsProps {
    user: User | null;
    roleLabel: string;
    profileContext: ProfileContext | null;
    isContractor: boolean;
    switching: boolean;
    onSwitch: (profile: string) => Promise<void>;
}

/** Desktop only: the profile switch, the chat, who is signed in, and sign out. */
function DesktopActions({
    user,
    roleLabel,
    profileContext,
    isContractor,
    switching,
    onSwitch,
}: ActionsProps): ReactElement {
    let profile: ReactElement | null = null;
    if (profileContext?.canSwitch) {
        profile = (
            <ProfileSwitchToggle
                canSwitch={true}
                activeProfile={profileContext.activeProfile}
                onSwitch={onSwitch}
                isLoading={switching}
            />
        );
    } else if (profileContext?.canBecomeContractor && !isContractor) {
        profile = (
            <BecomeContractorButton
                onClick={() => {
                    window.location.href = '/portal/become-contractor';
                }}
                compact={true}
            />
        );
    }
    return (
        <div className="hidden items-center gap-2 lg:flex">
            {profile}
            {isContractor ? null : (
                <a
                    href="/portal/chat"
                    className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-[#D3AA2C]"
                >
                    <MessageSquare className="h-4 w-4" />
                    <span>Chat</span>
                </a>
            )}
            <div className="ml-1 border-l border-border pl-3 text-right">
                <p className="max-w-[140px] truncate text-sm font-medium text-foreground">
                    {user?.first_name} {user?.last_name}
                </p>
                <p className="text-xs text-muted-foreground">{roleLabel}</p>
            </div>
            <LogoutForm withLabel={false} />
        </div>
    );
}

/** A subtle bar until the email is verified. */
function VerifyEmailBar({ user }: { user: User | null }): ReactElement | null {
    if (!user || user.email_verified_at) return null;
    return (
        <div className="border-b border-border bg-muted/50">
            <div className="flex items-center justify-center gap-2 px-4 py-2 text-sm text-muted-foreground">
                <AlertCircle className="h-3.5 w-3.5" />
                <span>Please verify your email.</span>
                <a href="/portal/account" className="font-medium text-foreground hover:underline">
                    Verify now
                </a>
            </div>
        </div>
    );
}

const FULL = 'flex min-h-0 flex-1 flex-col';
// w-full: inside the column flex, mx-auto alone shrank the page to its content (586 px).
const CONTAINED = 'mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8';

export default function PortalLayout({
    children,
    user,
    profileContext,
    currentPage,
    fullWidth = false,
}: PortalLayoutProps): ReactElement {
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const { switching, switchTo } = useProfileSwitch();
    const isContractor = profileContext?.activeProfile === 'contractor';
    const navItems = isContractor ? contractorNavItems : clientNavItems;
    const roleLabel = isContractor ? 'Contractor' : 'Client';
    const who = { user, roleLabel, profileContext, isContractor, switching, onSwitch: switchTo };

    return (
        <div className="flex min-h-screen flex-col bg-background text-foreground">
            {/* Navigation - full width like Facebook/LinkedIn */}
            <nav className="sticky top-0 z-50 border-b border-border bg-background" aria-label="Main navigation">
                <div className="px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 items-center justify-between">
                        <div className="flex min-w-0 flex-1 items-center gap-8">
                            <a href="/" className="flex shrink-0 items-center" aria-label="Home">
                                <BrandLogo className="h-9 w-auto" />
                            </a>
                            <DesktopLinks navItems={navItems} currentPage={currentPage} />
                        </div>
                        <div className="flex shrink-0 items-center gap-2">
                            <DesktopActions {...who} />
                            {/* Mobile: only hamburger menu */}
                            <button
                                onClick={() => {
                                    setMobileMenuOpen(!mobileMenuOpen);
                                }}
                                className="rounded-lg p-2 text-muted-foreground transition-colors hover:bg-muted lg:hidden"
                                aria-label={mobileMenuOpen ? 'Close menu' : 'Open menu'}
                                aria-expanded={mobileMenuOpen}
                            >
                                {mobileMenuOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                            </button>
                        </div>
                    </div>
                </div>
                {mobileMenuOpen ? (
                    <MobileDrawer
                        {...who}
                        navItems={navItems}
                        currentPage={currentPage}
                        onClose={() => {
                            setMobileMenuOpen(false);
                        }}
                    />
                ) : null}
            </nav>
            <VerifyEmailBar user={user} />
            <main className={fullWidth ? FULL : CONTAINED}>{children}</main>
        </div>
    );
}
