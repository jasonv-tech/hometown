import type { ReactElement } from 'react';
import { Briefcase } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import { TextsOffBadge } from '@/web/components/shared/TextsOff';
import { JobAmount, JobStatus, when, type Job } from './jobsData';

/** On a phone, a list of cards where the table would not fit. */
export function PhoneJobList({
    filtered,
    empty,
    onSelect,
}: {
    filtered: Job[];
    empty: { title: string; description: string };
    onSelect: (job: Job) => void;
}): ReactElement {
    return filtered.length === 0 ? (
        <Card>
            <CardContent className="flex flex-col items-center gap-2 py-6 text-center">
                <Briefcase className="h-8 w-8 text-muted-foreground" aria-hidden />
                <p className="text-sm font-semibold text-foreground">{empty.title}</p>
                <p className="text-xs text-muted-foreground">{empty.description}</p>
            </CardContent>
        </Card>
    ) : (
        <Card className="overflow-hidden">
            <CardContent className="divide-y divide-border p-0">
                {filtered.map((job) => (
                    <button
                        key={job.id}
                        type="button"
                        onClick={() => {
                            onSelect(job);
                        }}
                        className="flex w-full flex-col gap-1 px-4 py-3 text-left transition-colors hover:bg-muted/50"
                    >
                        <div className="flex items-center justify-between gap-2">
                            <p className="truncate text-sm font-medium text-foreground">
                                {job.customer?.name || 'No customer on file'}
                            </p>
                            <JobStatus job={job} />
                        </div>
                        <p className="truncate text-xs text-muted-foreground">{job.title ?? 'Job'}</p>
                        {job.customer?.texts_off ? <TextsOffBadge /> : null}
                        <div className="flex items-center justify-between gap-2 text-xs text-muted-foreground tabular-nums">
                            <span>{when(job)}</span>
                            <JobAmount job={job} />
                        </div>
                    </button>
                ))}
            </CardContent>
        </Card>
    );
}
