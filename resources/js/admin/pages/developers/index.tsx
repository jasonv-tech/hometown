import * as React from 'react';
import { Head, router } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { Button } from '@/admin/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/admin/ui/card';
import { Textarea } from '@/admin/ui/textarea';

interface Developer {
    id: number;
    public_id: string;
    name: string;
    email: string;
    status: string;
    share_bps: number;
    waived_until: string | null;
    connect: boolean;
}

interface Submission {
    id: number;
    plugin: string | null;
    version: string;
    status: string;
    sla_due_at: string | null;
    scopes: string[];
}

function Review({ submission }: { submission: Submission }) {
    const [note, setNote] = React.useState('');
    const answer = (value: string) => {
        router.post(
            `/dashboard/v2/developers/submissions/${String(submission.id)}/review`,
            { answer: value, note },
            { preserveScroll: true },
        );
    };

    return (
        <div className="space-y-2 border-t pt-3 first:border-t-0 first:pt-0">
            <p className="font-medium">
                {submission.plugin} {submission.version}{' '}
                <span className="text-xs text-[hsl(var(--v2-fg-muted))]">
                    due {submission.sla_due_at === null ? '-' : new Date(submission.sla_due_at).toLocaleDateString()}
                </span>
            </p>
            <p className="font-mono text-xs">{submission.scopes.join(' ')}</p>
            <Textarea
                rows={2}
                value={note}
                onChange={(e) => {
                    setNote(e.target.value);
                }}
                placeholder="Note for the developer"
                aria-label="Note"
            />
            <div className="flex gap-2">
                <Button
                    size="sm"
                    onClick={() => {
                        answer('approved');
                    }}
                >
                    Approve
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => {
                        answer('changes_requested');
                    }}
                >
                    Ask for changes
                </Button>
                <Button
                    size="sm"
                    variant="destructive-outline"
                    onClick={() => {
                        answer('rejected');
                    }}
                >
                    Reject
                </Button>
            </div>
        </div>
    );
}

/** The developer program from the team's side: who builds, their share, and what waits for review. */
export default function DevelopersIndex({
    developers,
    submissions,
}: {
    developers: Developer[];
    submissions: Submission[];
}): React.ReactElement {
    return (
        <Shell title="Developers" subtitle="Developer accounts, their revenue share and the submissions to review.">
            <Head title="Developers · Admin" />
            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Waiting for review</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {submissions.length === 0 ? (
                            <p className="text-sm text-[hsl(var(--v2-fg-muted))]">Nothing waits.</p>
                        ) : (
                            submissions.map((s) => <Review key={s.id} submission={s} />)
                        )}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Accounts</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {developers.map((d) => (
                            <div
                                key={d.id}
                                className="flex flex-wrap items-center justify-between gap-2 border-t pt-2 first:border-t-0 first:pt-0"
                            >
                                <div>
                                    <p className="font-medium">{d.name}</p>
                                    <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                                        {d.email} · {d.status} · {(d.share_bps / 100).toFixed(1)} %
                                        {d.waived_until !== null ? ` · waived until ${d.waived_until}` : ''}
                                    </p>
                                </div>
                                {d.status === 'pending' && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => {
                                            router.patch(
                                                `/dashboard/v2/developers/${String(d.id)}`,
                                                { status: 'active', share_bps: d.share_bps },
                                                { preserveScroll: true },
                                            );
                                        }}
                                    >
                                        Activate
                                    </Button>
                                )}
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </Shell>
    );
}
