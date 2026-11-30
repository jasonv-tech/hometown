import type { ReactElement } from 'react';
import { Briefcase, LogOut, X } from 'lucide-react';
import ProfileSwitchToggle from '@/components/ProfileSwitchToggle';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { csrfToken } from '@/lib/csrf';
import { cn } from '@/lib/utils';
import type { ProfileContext, User } from '@/types/user';
import type { NavItem } from './navItems';

/** Sign out posts the form with the page's token, so the server ends the session. */
export function LogoutForm({ withLabel }: { withLabel: boolean }): ReactElement {
    return (
        <form action="/logout" method="POST">
            <input type="hidden" name="_token" value={csrfToken()} />
            {withLabel ? (
                <button
                    type="submit"
                    className="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                >
                    <LogOut className="h-4 w-4 shrink-0" />
                    Sign out
                </button>
            ) : (
                <button
                    type="submit"
                    className="rounded-lg p-2 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                    aria-label="Sign out"
                >
                    <LogOut className="h-4 w-4" />
                </button>
            )}
        </form>
    );
}

export function DesktopLinks({
    navItems,
    currentPage,
}: {
    navItems: NavItem[];
    currentPage: string | undefined;
}): ReactElement {
    return (
        <div className="hidden items-center gap-1 lg:flex" role="menubar">
            {navItems.map((item) => {
                const Icon = item.icon;
                return (
                    <a
                        key={item.page}
                        href={item.href}
                        role="menuitem"
                        aria-current={currentPage === item.page ? 'page' : undefined}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors',
                            currentPage === item.page
                                ? 'bg-accent text-accent-foreground'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                        )}
                    >
                        <Icon className="h-4 w-4" />
                        {item.label}
                    </a>
                );
            })}
        </div>
    );
}

interface DrawerProps {
    user: User | null;
    roleLabel: string;
    navItems: NavItem[];
    currentPage: string | undefined;
    profileContext: ProfileContext | null;
    isContractor: boolean;
    switching: boolean;
    onSwitch: (profile: string) => Promise<void>;
    onClose: () => void;
}

/** Switch to the other profile, or the way to become a pro, below the links. */
function ProfileChoice({
    profileContext,
    isContractor,
    switching,
    onSwitch,
}: Pick<DrawerProps, 'profileContext' | 'isContractor' | 'switching' | 'onSwitch'>): ReactElement | null {
    if (profileContext?.canSwitch) {
        return (
            <div className="mt-4 border-t border-border px-3 pt-4">
                <ProfileSwitchToggle
                    canSwitch={true}
                    activeProfile={profileContext.activeProfile}
                    onSwitch={onSwitch}
                    isLoading={switching}
                />
            </div>
        );
    }
    if (!profileContext?.canBecomeContractor || isContractor) return null;
    return (
        <div className="mt-4 border-t border-border pt-4">
            <a
                href="/portal/become-contractor"
                className="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-foreground hover:bg-muted"
            >
                <Briefcase className="h-4 w-4 shrink-0" />
                Become a Contractor
            </a>
        </div>
    );
}

export function MobileDrawer(props: DrawerProps): ReactElement {
    const { user, roleLabel, navItems, currentPage, onClose } = props;
    return (
        <div className="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Navigation menu">
            <button type="button" aria-label="Close menu" className="fixed inset-0 bg-black/40" onClick={onClose} />
            <div className="fixed inset-y-0 left-0 flex w-72 max-w-[80vw] flex-col bg-background shadow-lg">
                <div className="flex h-16 items-center justify-between border-b border-border px-4">
                    <a href="/" className="flex items-center" aria-label="Home">
                        <BrandLogo className="h-8 w-auto" />
                    </a>
                    <button
                        onClick={onClose}
                        className="rounded-lg p-2 text-muted-foreground hover:bg-muted"
                        aria-label="Close menu"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>
                <div className="flex items-center gap-3 border-b border-border px-4 py-4">
                    <div className="flex h-10 w-10 items-center justify-center rounded-full bg-accent text-sm font-semibold text-accent-foreground">
                        {user?.first_name[0]}
                        {user?.last_name[0]}
                    </div>
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium text-foreground">
                            {user?.first_name} {user?.last_name}
                        </p>
                        <p className="text-xs text-muted-foreground">{roleLabel}</p>
                    </div>
                </div>
                <nav className="flex-1 overflow-y-auto px-3 py-3" aria-label="Portal navigation">
                    <div className="space-y-0.5">
                        {navItems.map((item) => {
                            const Icon = item.icon;
                            return (
                                <a
                                    key={item.page}
                                    href={item.href}
                                    aria-current={currentPage === item.page ? 'page' : undefined}
                                    className={cn(
                                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                                        currentPage === item.page
                                            ? 'bg-accent text-accent-foreground'
                                            : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                                    )}
                                >
                                    <Icon className="h-4 w-4 shrink-0" />
                                    {item.label}
                                </a>
                            );
                        })}
                    </div>
                    <ProfileChoice
                        profileContext={props.profileContext}
                        isContractor={props.isContractor}
                        switching={props.switching}
                        onSwitch={props.onSwitch}
                    />
                </nav>
                <div className="space-y-0.5 border-t border-border px-3 py-3">
                    <LogoutForm withLabel />
                </div>
            </div>
        </div>
    );
}
