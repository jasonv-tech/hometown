import type { ReactElement } from 'react';
import { Check, Users } from 'lucide-react';
import { motion } from 'framer-motion';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { listItem, listStagger } from '@/lib/motion';
import { initials, type Invite } from './types';

export default function ReceivedTab({
    received,
    busy,
    onAccept,
}: {
    received: Invite[];
    busy: number | null;
    onAccept: (id: number) => void;
}): ReactElement {
    if (received.length === 0) {
        return (
            <EmptyState
                icon={<Users className="h-6 w-6" />}
                title="No invites waiting"
                description="When a pro asks to connect with you, the invite shows up here."
            />
        );
    }
    return (
        <motion.div variants={listStagger} initial="hidden" animate="visible" className="space-y-3">
            {received.map((inv) => (
                <motion.div key={inv.id} variants={listItem}>
                    <Card className="shadow-sm transition-shadow hover:shadow-md">
                        <CardContent className="flex items-center gap-3 px-6 py-4">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-info/10 text-sm font-semibold text-info-ink">
                                {initials(inv.from)}
                            </div>
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-medium">
                                    {inv.from?.first_name} {inv.from?.last_name}
                                </p>
                                <p className="text-xs text-muted-foreground">Wants to connect</p>
                            </div>
                            <Button
                                size="sm"
                                loading={busy === inv.id}
                                onClick={() => {
                                    onAccept(inv.id);
                                }}
                            >
                                <Check className="h-4 w-4" />
                                Accept
                            </Button>
                        </CardContent>
                    </Card>
                </motion.div>
            ))}
        </motion.div>
    );
}
