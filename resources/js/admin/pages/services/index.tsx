import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Star } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { EmptyState } from '@/admin/patterns/empty-state';

interface Specialty {
    id: number;
    name: string;
    /** Pros who offer at least one of its services. */
    pros: number;
    subtypes: { id: number; name: string }[];
}

interface Props {
    specialties: Specialty[];
}

export default function ServicesIndex({ specialties }: Props): ReactElement {
    return (
        <>
            <Head title="Services" />
            <Shell
                breadcrumbs={[{ label: 'Services' }]}
                title="Services"
                subtitle="The trades pros can offer, with the services in each."
            >
                {specialties.length === 0 ? (
                    <EmptyState
                        icon={Star}
                        title="No trades yet"
                        description="Trades and their services come from the catalog the app and Homie share."
                    />
                ) : (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        {specialties.map((s) => (
                            <Card key={s.id}>
                                <CardHeader>
                                    <CardTitle>{s.name}</CardTitle>
                                    <CardDescription>
                                        {s.pros === 0
                                            ? 'No pros offer it yet'
                                            : `${String(s.pros)} ${s.pros === 1 ? 'pro offers' : 'pros offer'} it`}
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    {s.subtypes.length === 0 ? (
                                        <p className="text-sm text-[hsl(var(--v2-fg-muted))]">No services listed.</p>
                                    ) : (
                                        <ul className="flex flex-wrap gap-2">
                                            {s.subtypes.map((st) => (
                                                <li key={st.id}>
                                                    <Badge tone="neutral">{st.name}</Badge>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </Shell>
        </>
    );
}
