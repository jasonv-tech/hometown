import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { Briefcase, CalendarCheck, CheckCircle2, Plus, Star } from 'lucide-react';
import { Button } from '@/admin/ui/button';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { StatusRows } from '@/admin/patterns/appointment-list';
import { EmptyState } from '@/admin/patterns/empty-state';
import { StatCard } from '@/admin/patterns/stat-card';
import { serviceArea } from '@/admin/lib/service-area';
import type { Appointment, Company, ContractorDetailProps } from './types';

const plural = (n: number, one: string, many: string): string => `${String(n)} ${n === 1 ? one : many}`;

export function StatsRow({ stats }: { stats: ContractorDetailProps['stats'] }): ReactElement {
    return (
        <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
            <StatCard label="All jobs" value={stats.total_appointments} icon={Briefcase} />
            <StatCard label="Done" value={stats.completed} icon={CheckCircle2} tone="success" />
            <StatCard
                label="Coming up"
                value={stats.upcoming}
                icon={CalendarCheck}
                tone="primary"
                hint={stats.past_due > 0 ? `${plural(stats.past_due, 'past job', 'past jobs')} to close` : undefined}
            />
            <StatCard
                label="Average rating"
                value={Number(stats.rating) > 0 ? Number(stats.rating).toFixed(1) : 'No reviews'}
                icon={Star}
                tone="warning"
                hint={stats.reviews > 0 ? `From ${plural(stats.reviews, 'review', 'reviews')}` : undefined}
            />
        </div>
    );
}

export function CompanyCard({
    company,
    serviceAreaName,
}: {
    company: Company;
    serviceAreaName: string | null;
}): ReactElement {
    const listings = company.listings ?? [];
    // As the list writes it: what they typed, their ZIP once, and how far out they go.
    const where = serviceArea(company, serviceAreaName);
    return (
        <Card className="lg:col-span-2">
            <CardHeader>
                <div className="flex items-center justify-between">
                    <div>
                        <CardTitle>{company.name}</CardTitle>
                        <CardDescription>
                            Service area: {[where.area ?? 'No ZIP on file', where.radius].filter(Boolean).join(' · ')}
                        </CardDescription>
                    </div>
                    <Button size="sm" variant="outline" asChild>
                        <Link href={`/dashboard/v2/listings/create?company_id=${String(company.id)}`}>
                            <Plus className="size-3.5" /> New listing
                        </Link>
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                {listings.length === 0 ? (
                    <EmptyState title="No listings" description="Create the first listing for this company." />
                ) : (
                    <ul className="divide-y divide-[hsl(var(--v2-border))] text-sm">
                        {listings.map((l) => (
                            <li key={l.id} className="flex items-center justify-between py-2">
                                <Link href={`/dashboard/v2/listings/${String(l.id)}`} className="hover:underline">
                                    {l.title}
                                </Link>
                                {/* No rating per listing: reviews are of the business, and its rating is in the figures above. */}
                                <span className="text-[hsl(var(--v2-fg-muted))]">
                                    {l.price > 0 ? `From $${l.price.toLocaleString('en-US')}` : 'No price set'}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

export function UpcomingCard({
    appointments,
    nameQuery,
}: {
    appointments: Appointment[];
    nameQuery: string;
}): ReactElement {
    return (
        <Card className="lg:col-span-3">
            <CardHeader>
                <div className="flex items-center justify-between">
                    <div>
                        <CardTitle>Upcoming appointments</CardTitle>
                        <CardDescription>The next jobs booked for this contractor.</CardDescription>
                    </div>
                    <Button size="sm" variant="outline" asChild>
                        <Link href={`/dashboard/v2/appointments?q=${nameQuery}`}>All appointments</Link>
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                {appointments.length === 0 ? (
                    <EmptyState title="No upcoming work" description="The contractor is free for now." />
                ) : (
                    <StatusRows jobs={appointments} detail={(a) => a.customer ?? 'No customer on file'} />
                )}
            </CardContent>
        </Card>
    );
}
