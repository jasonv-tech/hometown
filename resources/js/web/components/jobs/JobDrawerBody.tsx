import type { ReactElement } from 'react';
import { MapPin, Phone, User as UserIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatPhone } from '@/lib/formatters';
import { JobActions } from '@/web/components/shared/JobActions';
import { TextsOffNote } from '@/web/components/shared/TextsOff';
import { JobStatus, type Job } from './jobsData';

/** Who the job is for and where: the ways to reach them they gave. */
function JobContact({ job }: { job: Job }): ReactElement {
    return (
        <Card>
            <CardContent className="space-y-3 p-4">
                <div className="flex items-center gap-3">
                    <UserIcon className="h-4 w-4 text-muted-foreground" aria-hidden />
                    <div className="min-w-0">
                        <p className="truncate text-sm font-medium">{job.customer?.name || 'No customer on file'}</p>
                        {job.customer?.email ? (
                            <p className="truncate text-xs text-muted-foreground">{job.customer.email}</p>
                        ) : null}
                    </div>
                </div>
                {job.customer?.texts_off ? <TextsOffNote name={job.customer.name} /> : null}
                {job.customer?.phone ? (
                    <div className="flex items-center gap-3">
                        <Phone className="h-4 w-4 text-muted-foreground" aria-hidden />
                        <a
                            href={`tel:${job.customer.phone}`}
                            className="text-sm text-foreground tabular-nums hover:underline"
                        >
                            {formatPhone(job.customer.phone)}
                        </a>
                    </div>
                ) : null}
                {job.address ? (
                    <div className="flex items-start gap-3">
                        <MapPin className="mt-0.5 h-4 w-4 text-muted-foreground" aria-hidden />
                        <p className="text-sm text-foreground">{job.address}</p>
                    </div>
                ) : null}
            </CardContent>
        </Card>
    );
}

export function JobDrawerBody({ job, onChange }: { job: Job; onChange: (job: Job) => void }): ReactElement {
    return (
        <div className="space-y-4 p-6">
            <JobContact job={job} />

            <div className="space-y-2">
                <div className="flex items-center justify-between">
                    <p className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">Status</p>
                    <JobStatus job={job} />
                </div>
                <JobActions job={job} onChange={onChange} />
            </div>

            {job.details ? (
                <div>
                    <p className="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase">Notes</p>
                    <p className="rounded-lg bg-muted/50 p-3 text-sm whitespace-pre-line text-foreground">
                        {job.details}
                    </p>
                </div>
            ) : null}

            <div className="grid grid-cols-2 gap-2">
                <Button variant="outline" className="h-10" asChild>
                    <a href={`/portal/contractor/projects/${String(job.id)}`}>Open job</a>
                </Button>
                <Button variant="outline" className="h-10" asChild>
                    <a href={`/portal/contractor/messages?appointment=${String(job.id)}`}>Message</a>
                </Button>
            </div>
        </div>
    );
}
