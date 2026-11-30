import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { Target } from 'lucide-react';
import { listItem, listStagger } from '@/lib/motion';
import type { LeadsByStatus } from '@/types/crm';
import { COLUMNS, leadsIn } from './board';
import { MobileLeadCard } from './LeadCards';

/** The stages one under the other, below md. */
export function MobileBoard({
    board,
    onMove,
}: {
    board: LeadsByStatus;
    onMove: (leadId: number, toStatus: string) => void;
}): ReactElement {
    return (
        <motion.div variants={listStagger} initial="hidden" animate="visible" className="space-y-3 md:hidden">
            {COLUMNS.map((col) => {
                const leads = leadsIn(board, col.key);
                return (
                    <motion.div key={col.key} variants={listItem}>
                        <section>
                            <div className="mb-2 flex items-center gap-2">
                                <h3 className="text-xs font-semibold tracking-wide text-foreground uppercase">
                                    {col.label}
                                </h3>
                                <span className="ml-1 inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-muted px-1.5 text-xs font-medium text-muted-foreground">
                                    {leads.length}
                                </span>
                            </div>
                            {leads.length === 0 ? (
                                <div className="flex items-center gap-2 rounded-lg border border-dashed border-border px-4 py-6 text-sm text-muted-foreground">
                                    <Target className="h-5 w-5 text-muted-foreground/40" />
                                    No leads in this stage
                                </div>
                            ) : (
                                <div className="space-y-2">
                                    {leads.map((lead) => (
                                        <MobileLeadCard key={lead.id} lead={lead} onMove={onMove} />
                                    ))}
                                </div>
                            )}
                        </section>
                    </motion.div>
                );
            })}
        </motion.div>
    );
}
