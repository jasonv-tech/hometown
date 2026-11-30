import { useEffect, useState } from 'react';
import { csrfToken } from '@/lib/csrf';
import { carryGuestChat, continueInPortalChat, keepGuestSessionFromLink } from '@/lib/guestMigration';
import { readJsonOrNull } from '@/lib/json';
import type { FieldErrors } from './fields';
import type { RegisterFields } from './RegisterForm';

/** WebAuthController::registrationInvite: a pro's invitation to a customer ("client") or a contractor's to another contractor. */
export interface RegistrationInvite {
    kind: 'client' | 'contractor';
    code: string;
    first_name?: string | null;
    email?: string | null;
    company_name?: string | null;
    brand_color?: string | null;
}

export function inviteOnPage(): RegistrationInvite | null {
    const raw = document.getElementById('web-app')?.dataset['invite'];
    try {
        return raw ? (JSON.parse(raw) as RegistrationInvite) : null;
    } catch {
        return null;
    }
}

const FAILED = 'We couldn’t create your account. Try again.';

/** Where a new account goes: an invited customer verifies their email first, a pro to onboarding, a customer home. */
function homeFor(invite: RegistrationInvite | null, isContractor: boolean | null): string {
    if (invite?.kind === 'client') return '/verify-email';
    return isContractor ? '/portal/contractor/onboarding' : '/portal/client';
}

function postRegistration(
    fields: RegisterFields,
    isContractor: boolean | null,
    invite: RegistrationInvite | null,
): Promise<Response> {
    return fetch('/register', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({ ...fields, is_contractor: isContractor, invite: invite?.code }),
    });
}

export interface Registration {
    isLoading: boolean;
    isMigrating: boolean;
    errors: FieldErrors;
    register: (fields: RegisterFields, isContractor: boolean | null) => Promise<void>;
}

/** The sign-up itself: the request, the server's errors, and the guest chat carried into the new account. */
export function useRegistration(invite: RegistrationInvite | null): Registration {
    const [isLoading, setIsLoading] = useState(false);
    const [isMigrating, setIsMigrating] = useState(false);
    const [errors, setErrors] = useState<FieldErrors>({});

    useEffect(() => {
        keepGuestSessionFromLink();
    }, []);

    const register = async (fields: RegisterFields, isContractor: boolean | null): Promise<void> => {
        setIsLoading(true);
        setErrors({});
        try {
            await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
            const response = await postRegistration(fields, isContractor, invite);
            if (!response.ok) {
                const data = await readJsonOrNull<{ errors?: FieldErrors; message?: string }>(response);
                setErrors(data?.errors ?? { general: data?.message ?? FAILED });
                return;
            }
            const migrated = await carryGuestChat(() => {
                setIsMigrating(true);
            });
            // Someone a pro invited verifies their email next: the pro is added once they do (PendingClientInvite).
            if (migrated && invite?.kind !== 'client') continueInPortalChat();
            else window.location.href = homeFor(invite, isContractor);
        } catch {
            setErrors({ general: FAILED });
        } finally {
            setIsLoading(false);
        }
    };

    return { isLoading, isMigrating, errors, register };
}
