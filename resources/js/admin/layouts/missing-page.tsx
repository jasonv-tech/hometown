import type { ReactElement } from 'react';
import { Head, Link } from '@inertiajs/react';
import { FileQuestion } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { EmptyState } from '@/admin/patterns/empty-state';
import { Button } from '@/admin/ui/button';

/** What the panel shows when the server names a page it does not have, instead of a blank screen. */
export default function MissingPage(): ReactElement {
    return (
        <>
            <Head title="Page not available" />
            <Shell title="Page not available">
                <EmptyState
                    icon={FileQuestion}
                    title="We can’t find this page"
                    description="It may have moved. Find what you need in the menu."
                    action={
                        <Button asChild variant="outline">
                            <Link href="/dashboard/v2">Back to the dashboard</Link>
                        </Button>
                    }
                />
            </Shell>
        </>
    );
}
