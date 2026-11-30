import type { ReactElement } from 'react';
import { Head, Link } from '@inertiajs/react';
import { Play } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { EmptyState } from '@/admin/patterns/empty-state';
import { statusTone } from '@/admin/features/calls/draftStatus';
import { BookedCard } from '@/admin/features/calls/detail/BookedCard';
import { CustomerCard } from '@/admin/features/calls/detail/CustomerCard';
import { ListingCard } from '@/admin/features/calls/detail/ListingCard';
import { MetaCard } from '@/admin/features/calls/detail/MetaCard';
import { ServiceCard, SlotCard } from '@/admin/features/calls/detail/ServiceCard';
import type { CallDetailProps } from '@/admin/features/calls/detail/types';

export default function CallDetailPage({
    draft,
    rep,
    customer,
    listing,
    selected_package,
    appointment,
}: CallDetailProps): ReactElement {
    return (
        <>
            <Head title={`Call Draft #${String(draft.id)}`} />
            <Shell
                breadcrumbs={[
                    { label: 'Call drafts', href: '/dashboard/v2/calls/drafts' },
                    { label: `Draft #${String(draft.id)}` },
                ]}
                title={
                    draft.contact_name
                        ? `${draft.contact_name} · Draft #${String(draft.id)}`
                        : `Call draft #${String(draft.id)}`
                }
                actions={
                    <div className="flex items-center gap-2">
                        <Badge tone={statusTone(draft.status)}>{draft.status}</Badge>
                        {appointment ? (
                            <Button asChild>
                                <Link href={`/dashboard/v2/appointments/${String(appointment.id)}`}>
                                    View appointment #{appointment.id}
                                </Link>
                            </Button>
                        ) : (
                            <Button asChild>
                                <Link href={`/dashboard/v2/calls/new?resume=${String(draft.id)}`}>
                                    <Play className="size-3.5" /> Resume call
                                </Link>
                            </Button>
                        )}
                    </div>
                }
            >
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <CustomerCard draft={draft} customer={customer} />
                    <MetaCard draft={draft} rep={rep} />
                    <ServiceCard draft={draft} selected_package={selected_package} />
                    <SlotCard draft={draft} />
                    {listing ? <ListingCard listing={listing} selected_package={selected_package} /> : null}
                    {appointment ? <BookedCard appointment={appointment} /> : null}
                    {!appointment && !listing ? (
                        <EmptyState
                            title="No suggested service yet"
                            description="The draft was saved before the quote finished. Resume it to capture the booking."
                        />
                    ) : null}
                </div>
            </Shell>
        </>
    );
}
