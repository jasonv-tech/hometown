import { useCallback, useState, type ReactElement } from 'react';
import { Plus, Target } from 'lucide-react';
import { toast } from 'sonner';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import EmptyState from '@/components/ui/EmptyState';
import { usePageProps } from '@/hooks/usePageProps';
import { csrfToken } from '@/lib/csrf';
import type { LeadsByStatus } from '@/types/crm';
import type { PortalPageProps } from '@/types/user';
import { boardOf, columnOf, moveAcross } from '@/web/components/leads/board';
import { KanbanBoard } from '@/web/components/leads/KanbanBoard';
import { MobileBoard } from '@/web/components/leads/MobileBoard';
import { NewLeadForm } from '@/web/components/leads/NewLeadForm';

/** Saves a lead's new stage; a refusal puts the board back as it was. */
function useStagePersist(setBoard: (board: LeadsByStatus) => void) {
    return useCallback(
        (leadId: number, status: string, previous: LeadsByStatus) => {
            fetch(`/portal/contractor/api/leads/${String(leadId)}/stage`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ status }),
            })
                .then((res) => {
                    if (!res.ok) throw new Error('stage update failed');
                })
                .catch(() => {
                    setBoard(previous);
                    toast.error('We couldn’t move the lead. It’s back where it was.');
                });
        },
        [setBoard],
    );
}

function NewLeadButton({ onClick, size }: { onClick: () => void; size?: 'sm' }): ReactElement {
    return (
        <Button size={size} onClick={onClick}>
            <Plus className="h-4 w-4" />
            New lead
        </Button>
    );
}

export default function ContractorLeads({ user, profileContext }: PortalPageProps): ReactElement {
    const rawLeads = usePageProps<LeadsByStatus>('leads', {});
    const [board, setBoard] = useState(() => boardOf(rawLeads));
    // "?new=1" opens the form, as a "New lead" link elsewhere asks.
    const [showForm, setShowForm] = useState(() => new URLSearchParams(window.location.search).get('new') === '1');
    const persist = useStagePersist(setBoard);
    const noLeads = Object.values(board).every((leads) => leads.length === 0);
    const open = (): void => {
        setShowForm(true);
    };
    const close = useCallback(() => {
        setShowForm(false);
    }, []);

    const moveOnPhone = (leadId: number, toStatus: string): void => {
        if (columnOf(board, leadId) === toStatus) return;
        setBoard(moveAcross(board, leadId, toStatus, 'end'));
        persist(leadId, toStatus, board);
    };

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-leads"
            title="Leads"
            subtitle="People who asked about work, from the first contact to a booked job."
            // With no leads, the empty state offers it: once is enough on a page with nothing else.
            actions={noLeads ? undefined : <NewLeadButton onClick={open} />}
        >
            {showForm && <NewLeadForm onClose={close} />}
            {/* No lead anywhere: one empty state, not four identical empty stages. */}
            {noLeads ? (
                <EmptyState
                    icon={<Target className="h-6 w-6" />}
                    title="No leads yet"
                    description="Requests from your booking page show up here. You can also add one yourself."
                    action={<NewLeadButton onClick={open} size="sm" />}
                />
            ) : (
                <>
                    <div className="hidden md:block">
                        <KanbanBoard board={board} setBoard={setBoard} persist={persist} />
                    </div>
                    <MobileBoard board={board} onMove={moveOnPhone} />
                </>
            )}
        </PageShell>
    );
}
