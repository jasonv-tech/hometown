import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { ListingForm } from './form';

interface Props {
    companies: { id: number; name: string }[];
}

export default function ListingCreate({ companies }: Props): ReactElement {
    return (
        <>
            <Head title="New listing" />
            <Shell
                breadcrumbs={[{ label: 'Listings', href: '/dashboard/v2/listings' }, { label: 'New' }]}
                title="New listing"
                contain="wide"
            >
                <ListingForm
                    initial={{ company_id: '', title: '', description: '', price: '', is_sponsored: false }}
                    companies={companies}
                    action="/dashboard/v2/listings"
                    method="post"
                    submitLabel="Create listing"
                />
            </Shell>
        </>
    );
}
