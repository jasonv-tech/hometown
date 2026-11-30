import type { ReactElement, ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { Bot, Briefcase, ClipboardCopy, FileText, HardHat, Inbox, MapPin, Users } from 'lucide-react';
import { toast } from 'sonner';
import { Shell } from '@/admin/layouts/shell';
import { Button } from '@/admin/ui/button';
import { Card } from '@/admin/ui/card';
import { StatCard, StatStrip } from '@/admin/patterns/stat-card';

interface Numbers {
    as_of: string;
    signups: {
        total: number;
        pros: number;
        customers: number;
        old_site: number;
        new_site: number;
        since: string | null;
        by_year: { year: number; pros: number; customers: number }[];
        states: number;
    };
    pros: { total: number; verified: number; verified_since_august: number; active_30_days: number; active_7_days: number };
    work: {
        jobs: number;
        completed: number;
        completed_value: number;
        priced_value: number;
        past_due: number;
        past_due_value: number;
        pros_with_jobs: number;
    };
    requests: { requests: number; customers: number; booked_by_ai: number; expired_without_a_pro: number };
    ai: { text_conversations: number; text_replies: number; app_chats: number; booked_by_ai: number };
}

const n = (v: number): string => v.toLocaleString('en-US');
const dollars = (v: number): string => v.toLocaleString('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 });

/** The same figures as plain lines, to paste into an email or a message. */
function asText(x: Numbers): string {
    return [
        `Hometown Workforce in numbers, as of ${x.as_of}`,
        '',
        `Signups: ${n(x.signups.total)} since ${x.signups.since ?? 'the start'} (${n(x.signups.pros)} pros, ${n(x.signups.customers)} customers), in ${n(x.signups.states)} states`,
        `Verified pros: ${n(x.pros.verified)} (${n(x.pros.verified_since_august)} since August)`,
        `Pros in the app: ${n(x.pros.active_30_days)} in the last 30 days, ${n(x.pros.active_7_days)} in the last 7`,
        `Jobs booked in the app: ${n(x.work.jobs)}, ${n(x.work.completed)} completed (${dollars(x.work.completed_value)})`,
        `Jobs priced in the app: ${dollars(x.work.priced_value)}`,
        `Customer requests: ${n(x.requests.requests)} from ${n(x.requests.customers)} customers; the AI booked ${n(x.requests.booked_by_ai)} by itself`,
        `Requests that expired with no pro to take them: ${n(x.requests.expired_without_a_pro)}`,
        `Text conversations the AI answered: ${n(x.ai.text_conversations)} (${n(x.ai.text_replies)} texts)`,
    ].join('\n');
}

function Section({ title, children }: { title: string; children: ReactNode }): ReactElement {
    return (
        <section className="space-y-3">
            <h2 className="text-sm font-semibold">{title}</h2>
            {children}
        </section>
    );
}

function Years({ years }: { years: Numbers['signups']['by_year'] }): ReactElement {
    const peak = Math.max(1, ...years.map((y) => y.pros + y.customers));
    return (
        <Card className="space-y-2.5 p-4 sm:p-5">
            {years.map((y) => (
                <div key={y.year} className="grid grid-cols-[3rem_1fr_7rem] items-center gap-3 text-sm">
                    <span className="font-medium tabular-nums">{y.year}</span>
                    <div
                        className="flex h-3.5 overflow-hidden rounded-sm bg-[hsl(var(--v2-surface-2))]"
                        role="img"
                        aria-label={`${String(y.year)}: ${String(y.pros)} pros and ${String(y.customers)} customers`}
                    >
                        <span className="h-full bg-[hsl(var(--v2-fg))]" style={{ width: `${String((y.pros / peak) * 100)}%` }} />
                        <span className="h-full bg-[#E2B93B]" style={{ width: `${String((y.customers / peak) * 100)}%` }} />
                    </div>
                    <span className="text-right text-[hsl(var(--v2-fg-muted))] tabular-nums">
                        {n(y.pros + y.customers)} · {n(y.pros)} pros
                    </span>
                </div>
            ))}
            <div className="flex gap-4 pt-1 text-xs text-[hsl(var(--v2-fg-muted))]">
                <span className="inline-flex items-center gap-1.5">
                    <span className="size-2.5 rounded-sm bg-[hsl(var(--v2-fg))]" aria-hidden /> Pros
                </span>
                <span className="inline-flex items-center gap-1.5">
                    <span className="size-2.5 rounded-sm bg-[#E2B93B]" aria-hidden /> Customers
                </span>
            </div>
        </Card>
    );
}

/** Hometown in numbers: real accounts and records only, the same figures as the one-page sheet. */
export default function NumbersIndex({ numbers: x }: { numbers: Numbers }): ReactElement {
    const copy = (): void => {
        void navigator.clipboard.writeText(asText(x)).then(
            () => toast.success('Copied. Paste it into an email or a message.'),
            () => toast.error('Copying is blocked in this browser. Open the sheet instead.'),
        );
    };

    return (
        <>
            <Head title="Numbers" />
            <Shell
                title="Hometown in numbers"
                subtitle={`As of ${x.as_of}. Real accounts and records only: Google Play's test robots, test and team accounts, and website visitors who never signed in are left out.`}
                actions={
                    <>
                        <Button variant="outline" onClick={copy}>
                            <ClipboardCopy /> Copy as text
                        </Button>
                        <Button asChild>
                            <a href="/dashboard/v2/numbers/sheet" target="_blank" rel="noopener">
                                <FileText /> One-page sheet
                            </a>
                        </Button>
                    </>
                }
            >
                <div className="space-y-8">
                    <StatStrip className="grid-cols-2 lg:grid-cols-4">
                        <StatCard strip label="Signups" value={n(x.signups.total)} icon={Users} hint={`Since ${x.signups.since ?? 'the start'}`} />
                        <StatCard strip label="States" value={n(x.signups.states)} icon={MapPin} hint="With people on Hometown" />
                        <StatCard strip label="Verified pros" value={n(x.pros.verified)} icon={HardHat} hint={`${n(x.pros.verified_since_august)} since August`} />
                        <StatCard strip label="Jobs priced in the app" value={dollars(x.work.priced_value)} icon={Briefcase} />
                    </StatStrip>

                    <Section title="Signups by year">
                        <Years years={x.signups.by_year} />
                        <p className="text-sm text-[hsl(var(--v2-fg-muted))]">
                            {n(x.signups.pros)} pros and {n(x.signups.customers)} customers. {n(x.signups.old_site)} signed up on the first site (2021
                            to 2025) and {n(x.signups.new_site)} on the new one.
                        </p>
                    </Section>

                    <Section title="Pros">
                        <StatStrip className="grid-cols-2 lg:grid-cols-4">
                            <StatCard strip label="Pro accounts" value={n(x.pros.total)} />
                            <StatCard strip label="Verified since August" value={n(x.pros.verified_since_august)} />
                            <StatCard strip label="In the app, last 30 days" value={n(x.pros.active_30_days)} />
                            <StatCard strip label="In the app, last 7 days" value={n(x.pros.active_7_days)} />
                        </StatStrip>
                    </Section>

                    <Section title="Work in the app">
                        <StatStrip className="grid-cols-2 lg:grid-cols-4">
                            <StatCard strip label="Jobs booked" value={n(x.work.jobs)} />
                            <StatCard strip label="Completed" value={n(x.work.completed)} />
                            <StatCard strip label="Completed work" value={dollars(x.work.completed_value)} />
                            <StatCard strip label="Pros with jobs" value={n(x.work.pros_with_jobs)} />
                        </StatStrip>
                        {x.work.past_due > 0 && (
                            <p className="text-sm text-[hsl(var(--v2-fg-muted))]">
                                {n(x.work.past_due)} more jobs ({dollars(x.work.past_due_value)}) are past their date and nobody closed them.{' '}
                                <a className="font-medium text-[hsl(var(--v2-fg))] underline underline-offset-4" href="/dashboard/v2/past-due-jobs">
                                    Mark the ones that were done
                                </a>
                                .
                            </p>
                        )}
                    </Section>

                    <Section title="Customers asking for work">
                        <StatStrip className="grid-cols-2 lg:grid-cols-4">
                            <StatCard strip label="Requests" value={n(x.requests.requests)} icon={Inbox} />
                            <StatCard strip label="Customers" value={n(x.requests.customers)} />
                            <StatCard strip label="Booked by the AI" value={n(x.requests.booked_by_ai)} />
                            <StatCard strip label="Expired, no pro took it" value={n(x.requests.expired_without_a_pro)} />
                        </StatStrip>
                    </Section>

                    <Section title="What the AI handled">
                        <StatStrip className="grid-cols-2 lg:grid-cols-4">
                            <StatCard strip label="Text conversations" value={n(x.ai.text_conversations)} icon={Bot} />
                            <StatCard strip label="Texts it answered" value={n(x.ai.text_replies)} />
                            <StatCard strip label="Chats with signed-in customers" value={n(x.ai.app_chats)} />
                            <StatCard strip label="Jobs it booked by itself" value={n(x.ai.booked_by_ai)} />
                        </StatStrip>
                    </Section>
                </div>
            </Shell>
        </>
    );
}
