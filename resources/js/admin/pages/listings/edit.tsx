import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { ListingForm } from './form';

interface Props {
    listing: {
        id: number;
        title: string;
        description: string | null;
        price: number;
        company_id: number;
        is_sponsored: boolean;
    };
    companies: { id: number; name: string }[];
}

export default function ListingEdit({ listing, companies }: Props): ReactElement {
    return (
        <>
            <Head title={`Edit ${listing.title}`} />
            <Shell
                breadcrumbs={[
                    { label: 'Listings', href: '/dashboard/v2/listings' },
                    { label: listing.title, href: `/dashboard/v2/listings/${String(listing.id)}` },
                    { label: 'Edit' },
                ]}
                title={`Edit ${listing.title}`}
                contain="wide"
            >
                <ListingForm
                    initial={{
                        company_id: listing.company_id,
                        title: listing.title,
                        description: listing.description ?? '',
                        // No price is an empty field, not "0.00".
                        price: listing.price > 0 ? String(listing.price) : '',
                        is_sponsored: listing.is_sponsored,
                    }}
                    companies={companies}
                    action={`/dashboard/v2/listings/${String(listing.id)}`}
                    method="put"
                    submitLabel="Save changes"
                />
            </Shell>
        </>
    );
}
