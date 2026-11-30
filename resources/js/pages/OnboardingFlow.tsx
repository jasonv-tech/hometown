import { useCallback, useEffect, useState, type ReactElement } from 'react';
import { Star } from 'lucide-react';
import Screen0Invitation from '../components/onboarding/Screen0Invitation';
import Screen2Identity from '../components/onboarding/Screen2Identity';
import Screen3HomeBase from '../components/onboarding/Screen3HomeBase';
import Screen4Ambition from '../components/onboarding/Screen4Ambition';
import Screen5SkillDiscovery from '../components/onboarding/Screen5SkillDiscovery';
import Screen6Handoff from '../components/onboarding/Screen6Handoff';
import Screen7Availability from '../components/onboarding/Screen7Availability';
import Screen8SkillDepth from '../components/onboarding/Screen8SkillDepth';
import Screen9Equipment from '../components/onboarding/Screen9Equipment';
import Screen10Pricing from '../components/onboarding/Screen10Pricing';
import Screen11Projection from '../components/onboarding/Screen11Projection';
import Screen12Mission from '../components/onboarding/Screen12Mission';
import Screen13FoundingComplete from '../components/onboarding/Screen13FoundingComplete';
import { csrfToken } from '@/lib/csrf';
import { readJson } from '@/lib/json';
import type {
    OnboardingCompany,
    OnboardingProgress,
    OnboardingUser,
    ScreenAnswers,
    ScreenProps,
} from '../components/onboarding/types';

interface ProgressPayload {
    progress: OnboardingProgress;
    user: OnboardingUser | null;
    company: OnboardingCompany | null;
}

interface Founding {
    progress: OnboardingProgress | null;
    user: OnboardingUser | null;
    company: OnboardingCompany | null;
}

const SCREENS: Record<number, ((props: ScreenProps) => ReactElement) | undefined> = {
    0: Screen0Invitation,
    2: Screen2Identity,
    3: Screen3HomeBase,
    4: Screen4Ambition,
    5: Screen5SkillDiscovery,
    6: Screen6Handoff,
    7: Screen7Availability,
    8: Screen8SkillDepth,
    9: Screen9Equipment,
    10: Screen10Pricing,
    11: Screen11Projection,
    12: Screen12Mission,
    13: Screen13FoundingComplete,
};

const JSON_HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

/** Reads the onboarding answer; a signed-out visitor goes to the login instead. */
async function payloadOf(response: Response): Promise<ProgressPayload | null> {
    if (response.status === 401) window.location.href = '/login';
    return response.ok ? readJson<ProgressPayload>(response) : null;
}

/** Where the pro is in the founding onboarding, loaded once and moved forward screen by screen. */
function useFounding(): { founding: Founding; loading: boolean; next: ScreenProps['onNext'] } {
    const [founding, setFounding] = useState<Founding>({ progress: null, user: null, company: null });
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        // The contractor portal's colors, as on every portal page.
        document.body.dataset['portal'] = 'contractor';
        const leaving = new AbortController();
        fetch('/api/onboarding/progress', { headers: JSON_HEADERS, credentials: 'same-origin', signal: leaving.signal })
            .then(payloadOf)
            .then((payload) => {
                if (payload) setFounding(payload);
            })
            .catch(() => undefined)
            .finally(() => {
                setLoading(false);
            });
        return () => {
            leaving.abort();
        };
    }, []);

    const started = founding.progress !== null;
    const next = useCallback(
        async (answers: ScreenAnswers) => {
            if (!started) return;
            const response = await fetch('/api/onboarding/update', {
                method: 'POST',
                headers: { ...JSON_HEADERS, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                credentials: 'same-origin',
                body: JSON.stringify(answers),
            }).catch(() => null);
            const payload = response ? await payloadOf(response) : null;
            if (!payload) return;
            setFounding(payload);
            // The last screen done, the pro lands on their dashboard.
            if (payload.progress.is_completed) window.location.href = '/portal/contractor';
        },
        [started],
    );

    return { founding, loading, next };
}

function FoundingBar({ percent }: { percent: number }): ReactElement {
    return (
        <div className="fixed top-0 right-0 left-0 z-50 border-b border-border bg-card">
            <div className="mx-auto max-w-4xl px-6 py-4">
                <div className="mb-2 flex items-center justify-between">
                    <div className="flex items-center space-x-3">
                        <div className="flex h-8 w-8 items-center justify-center rounded-full bg-portal-accent">
                            <Star className="h-5 w-5 text-portal-accent-fg" />
                        </div>
                        <span className="text-sm font-medium text-foreground">Founding Progress</span>
                    </div>
                    <span className="text-sm font-bold text-foreground">{percent}%</span>
                </div>
                <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                    <div
                        className="h-full bg-portal-accent transition-all duration-500"
                        style={{ width: `${String(percent)}%` }}
                    />
                </div>
            </div>
        </div>
    );
}

export default function OnboardingFlow(): ReactElement {
    const { founding, loading, next } = useFounding();
    const [googleMapsKey] = useState(
        () => document.querySelector<HTMLMetaElement>('meta[name="google-maps-api-key"]')?.content ?? '',
    );

    if (loading) {
        return (
            <div className="flex min-h-screen items-center justify-center bg-background">
                <div className="text-foreground">Loading…</div>
            </div>
        );
    }

    const { progress } = founding;
    const started = progress !== null && progress.current_screen > 0;
    const Screen = progress ? (SCREENS[progress.current_screen] ?? Screen0Invitation) : null;

    return (
        <div className="min-h-screen bg-background">
            {started && <FoundingBar percent={progress.founding_progress} />}
            <div className={started ? 'pt-24' : ''}>
                {progress && Screen && (
                    <Screen
                        progress={progress}
                        onNext={next}
                        user={founding.user}
                        company={founding.company}
                        googleMapsKey={googleMapsKey}
                    />
                )}
            </div>
        </div>
    );
}
