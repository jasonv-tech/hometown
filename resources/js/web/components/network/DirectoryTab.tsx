import { useState, type ReactElement } from 'react';
import { Search, UserPlus } from 'lucide-react';
import { motion } from 'framer-motion';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { Input } from '@/components/ui/input';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { listItem, listStagger } from '@/lib/motion';
import { initials, matchingPros, type Contact } from './types';

interface RowProps {
    pro: Contact;
    connected: boolean;
    busy: boolean;
    onInvite: (pro: Contact) => void;
}

function ProRow({ pro, connected, busy, onInvite }: RowProps): ReactElement {
    return (
        <motion.li
            variants={listItem}
            className="flex items-center gap-3 rounded-lg px-2 py-3 transition-colors hover:bg-muted/50"
        >
            <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-portal-accent-soft text-xs font-semibold text-foreground dark:bg-portal-accent-soft dark:text-foreground">
                {initials(pro)}
            </div>
            <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-medium">
                    {pro.first_name} {pro.last_name}
                </p>
                <p className="truncate text-xs text-muted-foreground">{pro.email}</p>
            </div>
            {connected ? (
                <StatusBadge status="accepted" label="Connected" size="sm" />
            ) : (
                <Button
                    size="sm"
                    variant="outline"
                    loading={busy}
                    onClick={() => {
                        onInvite(pro);
                    }}
                >
                    <UserPlus className="h-4 w-4" />
                    Invite
                </Button>
            )}
        </motion.li>
    );
}

export default function DirectoryTab({
    directory,
    connectedIds,
    busy,
    onInvite,
}: {
    directory: Contact[];
    connectedIds: Set<number>;
    busy: number | null;
    onInvite: (pro: Contact) => void;
}): ReactElement {
    const [search, setSearch] = useState('');
    const shown = matchingPros(directory, search);
    return (
        <Card className="shadow-sm">
            <CardHeader>
                <CardTitle className="text-base font-semibold">Directory</CardTitle>
                <CardDescription>Other approved pros on Hometown Workforce</CardDescription>
            </CardHeader>
            <CardContent className="space-y-3">
                <Input
                    placeholder="Search by name or email…"
                    value={search}
                    onChange={(e) => {
                        setSearch(e.target.value);
                    }}
                />
                {shown.length === 0 ? (
                    <EmptyState
                        icon={<Search className="h-6 w-6" />}
                        title="No pros match"
                        description="Try another name or email."
                        className="mt-4"
                    />
                ) : (
                    <motion.ul
                        variants={listStagger}
                        initial="hidden"
                        animate="visible"
                        className="divide-y divide-border"
                    >
                        {shown.map((c) => (
                            <ProRow
                                key={c.id}
                                pro={c}
                                connected={connectedIds.has(c.id)}
                                busy={busy === c.id}
                                onInvite={onInvite}
                            />
                        ))}
                    </motion.ul>
                )}
            </CardContent>
        </Card>
    );
}
