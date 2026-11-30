import * as React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { Card, CardContent } from '@/admin/ui/card';
import { Select } from '@/admin/ui/select';
import { Textarea } from '@/admin/ui/textarea';

type Status = 'open' | 'reviewing' | 'resolved';

interface Report {
    id: number;
    role: string;
    type: string;
    message: string;
    status: Status;
    admin_notes: string | null;
    has_screenshot: boolean;
    app_version: string | null;
    platform: string | null;
    created_at: string | null;
    user: { name: string; email: string } | null;
}

interface Props {
    status: Status | null;
    counts: Partial<Record<Status, number>>;
    reports: Report[];
}

const STATUSES: Status[] = ['open', 'reviewing', 'resolved'];

function ReportCard({ report }: { report: Report }): React.ReactElement {
    const [notes, setNotes] = React.useState(report.admin_notes ?? '');
    const save = (fields: Partial<Pick<Report, 'status' | 'admin_notes'>>): void => {
        router.patch(`/dashboard/v2/feedback/${String(report.id)}`, fields, { preserveScroll: true });
    };

    return (
        <Card>
            <CardContent className="space-y-3 p-4">
                <div className="flex flex-wrap items-center gap-2 text-xs text-[hsl(var(--v2-fg-muted))]">
                    <Badge>{report.type}</Badge>
                    <span>{report.user ? `${report.user.name} · ${report.user.email}` : 'Signed out'}</span>
                    <span>· {report.role}</span>
                    {report.platform !== null && (
                        <span>
                            · {report.platform} {report.app_version ?? ''}
                        </span>
                    )}
                    {report.created_at !== null && <span>· {new Date(report.created_at).toLocaleString()}</span>}
                </div>
                <p className="text-sm whitespace-pre-wrap">{report.message}</p>
                {report.has_screenshot && (
                    <a
                        className="text-sm underline"
                        href={`/dashboard/v2/feedback/${String(report.id)}/screenshot`}
                        target="_blank"
                        rel="noreferrer"
                    >
                        Open the screenshot
                    </a>
                )}
                <Textarea
                    value={notes}
                    onChange={(e) => {
                        setNotes(e.target.value);
                    }}
                    placeholder="What the team did about it"
                    aria-label="Team notes"
                    rows={2}
                />
                <div className="flex flex-wrap items-center gap-2">
                    <div className="w-40">
                        <Select
                            value={report.status}
                            aria-label="Status"
                            onChange={(e) => {
                                save({ status: e.target.value as Status });
                            }}
                        >
                            {STATUSES.map((status) => (
                                <option key={status} value={status}>
                                    {status}
                                </option>
                            ))}
                        </Select>
                    </div>
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={notes === (report.admin_notes ?? '')}
                        onClick={() => {
                            save({ admin_notes: notes });
                        }}
                    >
                        Save notes
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

/** What people send from "Send feedback" in the app, newest first, filtered by where the team is with it. */
export default function FeedbackIndex({ status, counts, reports }: Props): React.ReactElement {
    return (
        <Shell
            title="App feedback"
            subtitle="Bugs and ideas sent from the app. Note what you did and move each one to resolved."
        >
            <Head title="App feedback · Admin" />
            <div className="mb-4 flex flex-wrap gap-2 text-sm">
                <Link href="/dashboard/v2/feedback" className={status === null ? 'font-semibold' : 'underline'}>
                    All
                </Link>
                {STATUSES.map((s) => (
                    <Link
                        key={s}
                        href={`/dashboard/v2/feedback?status=${s}`}
                        className={status === s ? 'font-semibold' : 'underline'}
                    >
                        {s} ({counts[s] ?? 0})
                    </Link>
                ))}
            </div>
            <div className="space-y-3">
                {reports.length === 0 && <p className="text-sm text-[hsl(var(--v2-fg-muted))]">No feedback here.</p>}
                {reports.map((report) => (
                    <ReportCard key={report.id} report={report} />
                ))}
            </div>
        </Shell>
    );
}
