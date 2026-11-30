import React from 'react';
import { FileCheck2, MessageSquare } from 'lucide-react';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { languageOf, translator, type CopyKey } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import { JoinProgram } from '@/portal/features/developer/join-program';
import type { PortalBase } from '@/portal/features/developer/types';

interface Submission {
    id: string;
    plugin: string | null;
    version: string;
    status: string;
    submitted_at: string | null;
    sla_due_at: string | null;
    notes: string[];
}

const TONE: Record<string, string> = {
    approved: 'border-emerald-600/20 bg-emerald-50 text-emerald-800',
    changes_requested: 'border-amber-500/30 bg-amber-50 text-amber-900',
    in_review: 'border-amber-500/30 bg-amber-50 text-amber-900',
    submitted: 'border-border bg-card',
    rejected: 'border-border bg-muted text-muted-foreground',
};

const dayOf = (iso: string, language: string): string =>
    new Date(iso).toLocaleDateString(language === 'es' ? 'es-MX' : 'en-US', { month: 'short', day: 'numeric', year: 'numeric' });

/** The versions the developer sent for review, with the team's notes. */
export default function DeveloperSubmissions({ user, submissions, developer }: PortalBase & { submissions: Submission[]; developer: boolean }): React.ReactElement {
    const language = languageOf(user?.language);
    const t = translator(language);

    return (
        <DeveloperPage user={user} t={t} page="developer-submissions" title={t('submissions.title')} subtitle={t('submissions.subtitle')}>
            {!developer ? (
                <JoinProgram t={t} />
            ) : submissions.length === 0 ? (
                <Card className="flex flex-col items-center px-6 py-14 text-center">
                    <span className="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-muted">
                        <FileCheck2 className="h-6 w-6 text-muted-foreground" aria-hidden="true" />
                    </span>
                    <p className="mt-4 max-w-md text-sm text-muted-foreground">{t('submissions.empty')}</p>
                </Card>
            ) : (
                <Card className="divide-y divide-border">
                    {submissions.map((submission) => (
                        <div key={submission.id} className="space-y-3 p-5">
                            <div className="flex flex-wrap items-center gap-3">
                                <span className="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-primary/20">
                                    <FileCheck2 className="h-5 w-5 text-foreground" aria-hidden="true" />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="text-sm font-semibold">
                                        {submission.plugin}{' '}
                                        <code className="rounded-md bg-muted px-1.5 py-0.5 font-mono text-xs font-normal">{submission.version}</code>
                                    </p>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        {submission.submitted_at !== null ? t('submissions.sent', { date: dayOf(submission.submitted_at, language) }) : null}
                                        {submission.sla_due_at !== null ? ` · ${t('submissions.due', { date: dayOf(submission.sla_due_at, language) })}` : null}
                                    </p>
                                </div>
                                <span className={cn('rounded-full border px-2.5 py-1 text-xs font-semibold', TONE[submission.status] ?? 'border-border bg-card')}>
                                    {t(`submissions.status.${submission.status}` as CopyKey)}
                                </span>
                            </div>
                            {submission.notes.map((note) => (
                                <p key={note} className="flex gap-2 rounded-lg bg-muted px-3 py-2 text-sm">
                                    <MessageSquare className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                                    {note}
                                </p>
                            ))}
                        </div>
                    ))}
                </Card>
            )}
        </DeveloperPage>
    );
}
