import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDate, formatPhone } from '@/lib/formatters';
import { fadeIn } from '@/lib/motion';
import { WorkDone, type CustomerWithAnAccount } from './customersData';

/** The next job ahead, else the last one. */
function whenOf(person: CustomerWithAnAccount): string {
    if (person.next_job_at) return ` · next ${formatDate(person.next_job_at)}`;
    return person.last_job_at ? ` · last ${formatDate(person.last_job_at)}` : '';
}

/**
 * The people with an account the pro has worked for: they booked with Homie, in the app or on a call, or the pro
 * scheduled them from the app. More in docs/internal/audit/ContractorCustomers.tsx.md.
 */
export function WithAnAccount({ people }: { people: CustomerWithAnAccount[] }): ReactElement {
    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible">
            <Card className="overflow-hidden">
                <CardHeader className="pb-3">
                    <CardTitle className="text-base font-semibold">Customers with an account</CardTitle>
                    <CardDescription>People with a Hometown Workforce account who have a job with you.</CardDescription>
                </CardHeader>
                <CardContent className="divide-y divide-border border-t border-border p-0">
                    {people.map((person) => (
                        <a
                            key={person.user_id}
                            href={`/portal/contractor/projects/${String(person.job_id)}`}
                            className="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:outline-none"
                        >
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium text-foreground">{person.name}</p>
                                <p className="truncate text-xs text-muted-foreground">
                                    {person.email && person.email !== person.name
                                        ? person.email
                                        : formatPhone(person.phone)}
                                </p>
                            </div>
                            <div className="shrink-0 text-right">
                                {/* The jobs line says what has no price, so the row keeps two lines like every other. */}
                                <WorkDone
                                    cents={person.work_done_cents}
                                    unpriced={person.unpriced}
                                    className="font-semibold"
                                    note={false}
                                />
                                <p className="text-xs whitespace-nowrap text-muted-foreground">
                                    {person.jobs} {person.jobs === 1 ? 'job' : 'jobs'}
                                    {person.work_done_cents > 0 && (person.unpriced ?? 0) > 0
                                        ? `, ${String(person.unpriced)} with no price yet`
                                        : ''}
                                    {whenOf(person)}
                                </p>
                            </div>
                        </a>
                    ))}
                </CardContent>
            </Card>
        </motion.div>
    );
}
