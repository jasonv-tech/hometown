import React from 'react';
import { IconLogout as LogOut } from '@/components/icons';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { csrfToken } from '@/lib/csrf';
import type { ProfileContext, User } from '@/types/user';

/** Moves the person to their other profile, then to where the server sends them; without an answer, to that portal's home. */
async function switchProfile(context: ProfileContext): Promise<void> {
    const target = context.activeProfile === 'contractor' ? 'client' : 'contractor';
    const home = target === 'client' ? '/portal/client' : '/portal/contractor';
    try {
        const res = await fetch('/portal/profile/switch', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ profile: target }),
        });
        const data: unknown = await res.json();
        const redirect =
            typeof data === 'object' && data !== null ? (data as Record<string, unknown>)['redirect'] : null;
        window.location.href = typeof redirect === 'string' ? redirect : home;
    } catch {
        window.location.href = home;
    }
}

function signOut(): void {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/logout';
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = '_token';
    input.value = csrfToken();
    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
}

/** The other profile, and becoming a pro or a customer, with a rule under them when there is any. */
function ProfileSwitches({ context }: { context: ProfileContext }): React.ReactElement {
    const becomesPro = context.canBecomeContractor && !context.isContractor;
    const becomesCustomer = context.canBecomeClient && context.activeProfile === 'contractor';
    const any = context.canSwitch || context.canBecomeContractor || context.canBecomeClient;
    return (
        <>
            {context.canSwitch ? (
                <DropdownMenuItem onClick={() => void switchProfile(context)}>
                    Switch to {context.activeProfile === 'contractor' ? 'customer' : 'pro'} profile
                </DropdownMenuItem>
            ) : null}
            {becomesPro ? (
                <DropdownMenuItem asChild>
                    <a href="/portal/become-contractor">Become a pro</a>
                </DropdownMenuItem>
            ) : null}
            {becomesCustomer ? (
                <DropdownMenuItem asChild>
                    <a href="/portal/become-client">Add a customer profile</a>
                </DropdownMenuItem>
            ) : null}
            {any ? <DropdownMenuSeparator /> : null}
        </>
    );
}

/** The links that change who the person is here: the profile switches, then the Estimate API for its owners. */
function ProfileLinks({ context }: { context: ProfileContext | null }): React.ReactElement | null {
    if (context === null) return null;
    return (
        <>
            <ProfileSwitches context={context} />
            {context.hasApiAccess === true ? (
                <DropdownMenuItem asChild>
                    <a href="/portal/developer">Estimate API</a>
                </DropdownMenuItem>
            ) : null}
        </>
    );
}

/** The avatar's menu: who is signed in, the profile links, the account, support and signing out. */
export function UserMenu({
    user,
    context,
    profileLabel,
    accountHref,
}: {
    user: User | null;
    context: ProfileContext | null;
    profileLabel: string;
    accountHref: string;
}): React.ReactElement {
    const initials = `${user?.first_name[0] ?? ''}${user?.last_name[0] ?? ''}`;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger className="flex h-10 items-center gap-2 rounded-md px-1.5 transition-colors hover:bg-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-ring/50 md:h-9">
                <Avatar className="h-7 w-7">
                    <AvatarFallback className="bg-portal-accent-soft text-[10px] font-semibold text-foreground">
                        {(initials === '' ? 'U' : initials).toUpperCase()}
                    </AvatarFallback>
                </Avatar>
                <div className="hidden text-right md:block">
                    <p className="truncate text-xs leading-tight font-semibold text-foreground">
                        {user?.first_name} {user?.last_name}
                    </p>
                    <p className="text-[10px] leading-tight text-muted-foreground">{profileLabel}</p>
                </div>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-52">
                <DropdownMenuLabel className="truncate text-xs">{user?.email}</DropdownMenuLabel>
                <DropdownMenuSeparator />
                <ProfileLinks context={context} />
                <DropdownMenuItem asChild>
                    <a href={accountHref}>Account</a>
                </DropdownMenuItem>
                <DropdownMenuItem asChild>
                    <a href="/portal/support">Support</a>
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem onClick={signOut}>
                    <LogOut className="h-4 w-4" />
                    Sign out
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
