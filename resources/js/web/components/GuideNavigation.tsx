import type { ReactElement } from 'react';
import React from 'react';
import { BookOpen, ChevronDown, Search, User, Briefcase, Star } from 'lucide-react';
import { cn } from '@/lib/utils';
import { ROLE_CLIENT, ROLE_CONTRACTOR } from '@/data/guide-sections';
import type { GuideRole, NavTopic } from '@/data/guide-sections';

interface GuideNavigationProps {
    activeRole: GuideRole;
    onRoleChange: (role: GuideRole) => void;
    query: string;
    onQueryChange: (q: string) => void;
    navTopics: NavTopic[];
    activeSectionId: string;
    onSectionClick: (id: string) => void;
    scrollProgress: number;
    onStartTour: () => void;
}

function RolePill({
    active,
    onClick,
    icon,
    label,
}: {
    active: boolean;
    onClick: () => void;
    icon: React.ReactNode;
    label: string;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                'inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold transition-colors',
                active
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'border-border bg-card text-foreground hover:bg-muted',
            )}
        >
            <span className={active ? 'text-primary-foreground' : 'text-muted-foreground'}>{icon}</span>
            {label}
        </button>
    );
}

function WhereYouAre({ progress, label }: { progress: number; label: string }): ReactElement {
    return (
        <>
            {/* Reading progress */}
            <div className="mb-4 hidden lg:block">
                <div className="mb-1 flex items-center justify-between">
                    <p className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        Reading progress
                    </p>
                    <p className="text-xs font-semibold text-foreground">{Math.round(progress)}%</p>
                </div>
                <div className="h-2 overflow-hidden rounded-full border border-border bg-muted">
                    <div className="h-full bg-primary transition-all" style={{ width: `${String(progress)}%` }} />
                </div>
            </div>

            {/* Current section indicator */}
            <div className="mb-4 hidden rounded-lg border border-border bg-muted p-4 lg:block">
                <p className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">You are here</p>
                <p className="mt-1 font-semibold text-foreground">{label}</p>
            </div>
        </>
    );
}

function RolePills({
    activeRole,
    onRoleChange,
}: {
    activeRole: GuideRole;
    onRoleChange: (role: GuideRole) => void;
}): ReactElement {
    return (
        <div className="mb-4 flex flex-wrap gap-2">
            <RolePill
                active={activeRole === ROLE_CLIENT}
                onClick={() => {
                    onRoleChange(ROLE_CLIENT);
                }}
                icon={<User className="h-4 w-4" />}
                label="Customer"
            />
            <RolePill
                active={activeRole === ROLE_CONTRACTOR}
                onClick={() => {
                    onRoleChange(ROLE_CONTRACTOR);
                }}
                icon={<Briefcase className="h-4 w-4" />}
                label="Pro"
            />
        </div>
    );
}

function SaveTip(): ReactElement {
    return (
        <div className="mt-5 hidden rounded-lg border border-border bg-muted p-4 lg:block">
            <p className="font-semibold text-foreground">Tip</p>
            <p className="mt-1 text-sm text-muted-foreground">
                Use the checklist to keep your place. It saves on this device.
            </p>
        </div>
    );
}

export default function GuideNavigation({
    activeRole,
    onRoleChange,
    query,
    onQueryChange,
    navTopics,
    activeSectionId,
    onSectionClick,
    scrollProgress,
    onStartTour,
}: GuideNavigationProps): ReactElement {
    const activeLabel = navTopics.find((t) => t.id === activeSectionId)?.label || 'Overview';

    const sectionLinks = navTopics.map((t) => (
        <a
            key={t.id}
            href={`#${t.id}`}
            onClick={() => {
                onSectionClick(t.id);
            }}
            className={cn(
                'block rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                activeSectionId === t.id
                    ? 'border border-foreground/25 bg-muted text-foreground'
                    : 'text-muted-foreground hover:bg-muted hover:text-foreground',
            )}
        >
            {t.label}
        </a>
    ));

    // On a phone the menu sat above the guide and filled the first screen: there it
    // keeps the role, the tour and the search, and folds the sections away.
    return (
        <aside className="lg:col-span-4 xl:col-span-3">
            <div className="rounded-xl border border-border bg-card p-5 lg:sticky lg:top-20">
                <div className="mb-4 flex items-center gap-2">
                    <BookOpen className="h-5 w-5 text-foreground" />
                    <p className="font-semibold text-foreground">In this guide</p>
                </div>

                <WhereYouAre progress={scrollProgress} label={activeLabel} />

                <RolePills activeRole={activeRole} onRoleChange={onRoleChange} />

                {/* Tour button */}
                <button
                    type="button"
                    onClick={onStartTour}
                    className="mb-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground transition-colors hover:bg-[#D3AA2C]"
                >
                    Start guided tour <Star className="h-4 w-4" />
                </button>

                {/* Search */}
                <div className="relative mb-4">
                    <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <input
                        value={query}
                        onChange={(e) => {
                            onQueryChange(e.target.value);
                        }}
                        placeholder="Search this guide"
                        aria-label="Search this guide"
                        className="w-full rounded-xl border border-border bg-card py-2.5 pr-3 pl-10 text-sm font-medium text-foreground placeholder:text-muted-foreground focus:ring-2 focus:ring-ring focus:outline-none"
                    />
                </div>

                {/* Section links: folded on a phone, always open beside the guide */}
                <details className="group lg:hidden">
                    <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-lg border border-border px-3 py-2.5 text-sm font-medium text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none [&::-webkit-details-marker]:hidden">
                        Sections
                        <span className="flex min-w-0 items-center gap-2 text-muted-foreground">
                            <span className="truncate">{activeLabel}</span>
                            <ChevronDown
                                className="h-4 w-4 shrink-0 transition-transform group-open:rotate-180"
                                aria-hidden
                            />
                        </span>
                    </summary>
                    <div className="mt-2 space-y-1">{sectionLinks}</div>
                </details>
                <div className="hidden space-y-1 lg:block">{sectionLinks}</div>

                <SaveTip />
            </div>
        </aside>
    );
}
