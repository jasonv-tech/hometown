import { useState, type ReactElement } from 'react';
import { MessageCircle, Plus } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { contractorNavGroups } from '@/components/layouts/contractorNav';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/components/ui/ConfirmDialog';
import EmptyState from '@/components/ui/EmptyState';
import type { PortalPageProps } from '@/types/user';
import NewTicketDialog from '@/web/components/support/NewTicketDialog';
import TicketDetail from '@/web/components/support/TicketDetail';
import TicketList, { StatusFilters } from '@/web/components/support/TicketList';
import { useTickets } from '@/web/components/support/useTickets';

/** The pro's menu and words, or the customer's. */
function shellFor(asContractor: boolean) {
    return asContractor
        ? {
              navigation: contractorNavGroups,
              homeHref: '/portal/contractor',
              profileLabel: 'Pro',
              subtitle: 'Ask about your account, a job or anything else. We answer here and email you when we do.',
          }
        : {
              navigation: clientNavGroups,
              homeHref: '/portal/client',
              profileLabel: 'Customer',
              subtitle:
                  'Ask about your account, an appointment or anything else. We answer here and email you when we do.',
          };
}

export default function PortalSupportPage({ user, profileContext }: PortalPageProps): ReactElement {
    const asContractor = profileContext?.activeProfile === 'contractor';
    const tickets = useTickets();
    const [showNewTicketForm, setShowNewTicketForm] = useState(false);
    const { confirm, ConfirmDialog } = useConfirm();
    const { selected } = tickets;
    // No tickets at all, not just none under a filter: one empty state instead of a list and a panel.
    const noTicketsYet =
        !tickets.loading && tickets.statusFilter === 'all' && tickets.tickets.length === 0 && !showNewTicketForm;
    const reload = (ticketId: number): void => {
        void tickets.refresh();
        void tickets.open(ticketId);
    };

    return (
        // The portal's own shell and menu, like every portal page.
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="portal-support"
            {...shellFor(asContractor)}
            eyebrow="SETTINGS"
            title="Support"
            actions={
                <Button
                    onClick={() => {
                        setShowNewTicketForm(true);
                    }}
                >
                    <Plus className="h-4 w-4" />
                    New ticket
                </Button>
            }
        >
            {ConfirmDialog}
            <div className="space-y-6">
                <NewTicketDialog open={showNewTicketForm} setOpen={setShowNewTicketForm} onCreated={reload} />
                {noTicketsYet ? (
                    <EmptyState
                        icon={<MessageCircle className="h-6 w-6" />}
                        title="No tickets yet"
                        description="Use New ticket above to ask us anything. We answer here and email you when we do."
                    />
                ) : (
                    <>
                        <StatusFilters value={tickets.statusFilter} onChange={tickets.setStatusFilter} />
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                            <TicketList
                                tickets={tickets.tickets}
                                loading={tickets.loading}
                                filtered={tickets.statusFilter !== 'all'}
                                selectedId={selected?.id}
                                onOpen={(id) => void tickets.open(id)}
                            />
                            <TicketDetail
                                ticket={selected}
                                confirm={confirm}
                                onChanged={() => {
                                    if (selected) reload(selected.id);
                                }}
                            />
                        </div>
                    </>
                )}
            </div>
        </PageShell>
    );
}
