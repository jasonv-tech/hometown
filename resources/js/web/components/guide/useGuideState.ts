import { useCallback, useEffect, useState } from 'react';
import {
    ROLE_CLIENT,
    ROLE_CONTRACTOR,
    STORAGE_KEY,
    type GuideRole,
    type NavTopic,
    type TourStep,
} from '@/data/guide-sections';
import { readSaved } from '@/lib/savedChoice';

/** What the guide remembers on this device: the side last read and the checklist items ticked. */
interface GuideProgress {
    role: GuideRole;
    done: Record<string, boolean | undefined>;
}

function storedProgress(): Partial<GuideProgress> | null {
    const raw = readSaved(STORAGE_KEY);
    try {
        return raw ? (JSON.parse(raw) as Partial<GuideProgress>) : null;
    } catch {
        return null;
    }
}

/**
 * The side of the guide: a signed-in person's own, otherwise the one last read here. The checklist ticks are kept with
 * it in localStorage.
 */
export interface GuideProgressState {
    progress: GuideProgress;
    toggleDone: (key: string) => void;
    setRole: (role: GuideRole) => void;
}

export function useGuideProgress(signedInRole: GuideRole | null): GuideProgressState {
    const [progress, setProgress] = useState<GuideProgress>(() => {
        const stored = storedProgress();
        const storedRole = stored?.role === ROLE_CONTRACTOR || stored?.role === ROLE_CLIENT ? stored.role : ROLE_CLIENT;
        return { role: signedInRole ?? storedRole, done: stored?.done ?? {} };
    });

    useEffect(() => {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(progress));
        } catch {
            // Storage off (private window): the ticks last for this visit only.
        }
    }, [progress]);

    const toggleDone = useCallback((key: string) => {
        setProgress((prev) => ({ ...prev, done: { ...prev.done, [key]: !prev.done[key] } }));
    }, []);
    const setRole = useCallback((role: GuideRole) => {
        setProgress((prev) => ({ ...prev, role }));
    }, []);

    return { progress, toggleDone, setRole };
}

/** How far down the page the reader is, from 0 to 100. */
export function useScrollProgress(): number {
    const [scrollProgress, setScrollProgress] = useState(0);
    useEffect(() => {
        const update = (): void => {
            const doc = document.documentElement;
            const max = Math.max(1, doc.scrollHeight - doc.clientHeight);
            setScrollProgress(Math.min(100, Math.max(0, (window.scrollY / max) * 100)));
        };
        const first = requestAnimationFrame(update);
        window.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        return () => {
            cancelAnimationFrame(first);
            window.removeEventListener('scroll', update);
            window.removeEventListener('resize', update);
        };
    }, []);
    return scrollProgress;
}

/** The section on screen, for the menu; the most visible one wins. */
export function useActiveSection(navTopics: NavTopic[]): [string, (id: string) => void] {
    const [activeSectionId, setActiveSectionId] = useState('overview');
    useEffect(() => {
        const elements = navTopics.flatMap((t) => document.getElementById(t.id) ?? []);
        if (elements.length === 0) return undefined;
        const observer = new IntersectionObserver(
            (entries) => {
                const visible = entries
                    .filter((e) => e.isIntersecting)
                    .sort((a, b) => b.intersectionRatio - a.intersectionRatio);
                const top = visible[0]?.target.id;
                if (top) setActiveSectionId(top);
            },
            { root: null, threshold: [0.15, 0.25, 0.35, 0.5, 0.65], rootMargin: '-10% 0px -70% 0px' },
        );
        elements.forEach((el) => {
            observer.observe(el);
        });
        return () => {
            observer.disconnect();
        };
    }, [navTopics]);
    return [activeSectionId, setActiveSectionId];
}

/** The guided tour: one step at a time, scrolling to and lighting up the section it talks about. */
export interface Tour {
    open: boolean;
    index: number;
    highlightSectionId: string | null;
    start: () => void;
    prev: () => void;
    next: () => void;
    close: () => void;
    reset: () => void;
}

export function useTour(steps: TourStep[], setActiveSectionId: (id: string) => void): Tour {
    const [open, setOpen] = useState(false);
    const [index, setIndex] = useState(0);
    const highlightSectionId = open ? (steps[index]?.targetId ?? null) : null;

    const go = useCallback(
        (next: number) => {
            const step = steps[next];
            if (!step) {
                setOpen(false);
                return;
            }
            setIndex(next);
            setOpen(true);
            document.getElementById(step.targetId)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            setActiveSectionId(step.targetId);
        },
        [steps, setActiveSectionId],
    );

    return {
        open,
        index,
        highlightSectionId,
        start: () => {
            go(0);
        },
        prev: () => {
            go(Math.max(0, index - 1));
        },
        next: () => {
            go(index + 1);
        },
        close: () => {
            setOpen(false);
        },
        reset: () => {
            setOpen(false);
            setIndex(0);
        },
    };
}
