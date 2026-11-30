import type { ReactElement } from 'react';
import { MessageSquare, Share2, Users } from 'lucide-react';
import { motion } from 'framer-motion';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { listItem, listStagger } from '@/lib/motion';
import { cn } from '@/lib/utils';
import { initials, type Connection } from './types';

/** Pass a job or write to a pro already connected. */
function ConnectedActions({ contactId }: { contactId: number }): ReactElement {
    return (
        <div className="grid grid-cols-2 gap-2">
            <Button size="sm" variant="outline" asChild className="w-full">
                <a href={`/portal/contractor/referrals?to=${String(contactId)}`}>
                    <Share2 className="h-3.5 w-3.5" />
                    Pass job
                </a>
            </Button>
            <Button size="sm" variant="outline" asChild className="w-full">
                <a href={`/portal/contractor/messages?peer=${String(contactId)}`}>
                    <MessageSquare className="h-3.5 w-3.5" />
                    Message
                </a>
            </Button>
        </div>
    );
}

function ConnectionCard({ connection: c }: { connection: Connection }): ReactElement {
    const contactId = c.status === 'accepted' ? c.contact?.id : undefined;
    return (
        <Card className="shadow-sm transition-shadow hover:shadow-md">
            <CardContent className="flex flex-col gap-3 p-4">
                <div className="flex items-center gap-3">
                    <div
                        className={cn(
                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                            c.status === 'accepted'
                                ? 'bg-success/10 text-success-ink'
                                : 'bg-muted text-muted-foreground',
                        )}
                    >
                        {initials(c.contact)}
                    </div>
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium">
                            {c.contact?.first_name} {c.contact?.last_name}
                        </p>
                        <p className="truncate text-xs text-muted-foreground">{c.contact?.email}</p>
                    </div>
                    <StatusBadge status={c.status} size="sm" />
                </div>
                {contactId ? <ConnectedActions contactId={contactId} /> : null}
            </CardContent>
        </Card>
    );
}

export default function ConnectionsTab({
    connections,
    onBrowse,
}: {
    connections: Connection[];
    onBrowse: () => void;
}): ReactElement {
    if (connections.length === 0) {
        return (
            <EmptyState
                icon={<Users className="h-6 w-6" />}
                title="No connections yet"
                description="Connect with pros you trust, so you can pass each other the jobs you can’t take."
                action={
                    <Button variant="outline" onClick={onBrowse}>
                        Browse the directory
                    </Button>
                }
            />
        );
    }
    return (
        <motion.div
            variants={listStagger}
            initial="hidden"
            animate="visible"
            className="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3"
        >
            {connections.map((c) => (
                <motion.div key={c.id} variants={listItem}>
                    <ConnectionCard connection={c} />
                </motion.div>
            ))}
        </motion.div>
    );
}
