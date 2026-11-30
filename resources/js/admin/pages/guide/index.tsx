import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Kbd } from '@/admin/ui/kbd';

export default function GuideIndex(): ReactElement {
    return (
        <>
            <Head title="Guide" />
            <Shell breadcrumbs={[{ label: 'Guide' }]} title="Guide">
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Taking a call</CardTitle>
                            <CardDescription>What to do, in order.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm leading-6">
                            <ol className="list-decimal space-y-1 pl-4">
                                <li>
                                    Press <Kbd>N</Kbd> to start a new call intake.
                                </li>
                                <li>Paste the caller's phone, hit Enter to look them up.</li>
                                <li>Type the ZIP and the service. The price appears in the middle column.</li>
                                <li>Read any of the 3 slots to the customer. Click the one they pick.</li>
                                <li>Once they agree to the time and the price, take their name, email and address.</li>
                                <li>
                                    Book it with the Book button, or <Kbd>⌘</Kbd> <Kbd>Enter</Kbd> on a keyboard. The
                                    customer gets a confirmation email at the address you took.
                                </li>
                            </ol>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>When something feels off</CardTitle>
                            <CardDescription>Common situations, and what to do.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm leading-6">
                            <p>
                                <strong>No pro in that ZIP.</strong> The panel shows a "Hometown fallback" banner and
                                keeps the standard 4-business-day lead time. Continue booking. We'll cover it.
                            </p>
                            <p>
                                <strong>Customer wants to think.</strong> Save the draft (<Kbd>⌘</Kbd> <Kbd>S</Kbd> on a
                                keyboard). You can resume it from Call drafts in the menu.
                            </p>
                            <p>
                                <strong>A time is no longer available.</strong> The times refresh on their own. If one
                                was taken during the call, read the customer the new first three.
                            </p>
                        </CardContent>
                    </Card>
                </div>
            </Shell>
        </>
    );
}
