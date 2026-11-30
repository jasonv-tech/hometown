import { useRef, useState, type ReactElement } from 'react';
import {
    closestCorners,
    DndContext,
    DragOverlay,
    KeyboardSensor,
    PointerSensor,
    useDroppable,
    useSensor,
    useSensors,
    type DragEndEvent,
    type DragOverEvent,
    type DragStartEvent,
} from '@dnd-kit/core';
import { SortableContext, sortableKeyboardCoordinates, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { Target } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { CrmLead, LeadsByStatus } from '@/types/crm';
import { columnOf, COLUMNS, leadsIn, moveAcross, reorderWithin, type Column } from './board';
import { LeadCard } from './LeadCards';

function KanbanColumn({ column, leads }: { column: Column; leads: CrmLead[] }): ReactElement {
    const { setNodeRef, isOver } = useDroppable({ id: column.key, data: { type: 'column', columnKey: column.key } });
    return (
        <div
            className={cn(
                'flex min-w-0 flex-col rounded-lg border bg-muted/40 transition-colors',
                isOver ? 'border-foreground/30 bg-muted' : 'border-border',
            )}
        >
            <div className="flex items-center gap-2 border-b border-border px-3 py-2.5">
                <h3 className="text-xs font-semibold tracking-wide text-foreground uppercase">{column.label}</h3>
                <span className="ml-auto inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-muted px-1.5 text-xs font-medium text-muted-foreground">
                    {leads.length}
                </span>
            </div>
            <div
                ref={setNodeRef}
                className="flex-1 overflow-y-auto p-2"
                style={{ maxHeight: 'calc(100vh - 280px)', minHeight: '120px' }}
            >
                <SortableContext items={leads.map((l) => l.id)} strategy={verticalListSortingStrategy}>
                    <div className="space-y-2">
                        {leads.length === 0 ? (
                            <div
                                className={cn(
                                    'flex flex-col items-center justify-center rounded-lg border border-dashed py-4 text-center transition-colors',
                                    isOver ? 'border-foreground/25 bg-muted' : 'border-transparent',
                                )}
                            >
                                <Target className="mb-2 h-8 w-8 text-muted-foreground/40" />
                                <p className="text-sm text-muted-foreground">
                                    {isOver ? 'Drop here' : 'No leads in this stage'}
                                </p>
                            </div>
                        ) : (
                            leads.map((lead) => <LeadCard key={lead.id} lead={lead} />)
                        )}
                    </div>
                </SortableContext>
            </div>
        </div>
    );
}

interface Drag {
    lead: CrmLead;
    column: string;
    /** The board when the drag began, to put back if the server refuses the move. */
    snapshot: LeadsByStatus;
}

/**
 * The board from md up. A card moves across stages as it is dragged, so the others make room; on drop it takes its
 * place, and a new stage is saved.
 */
export function KanbanBoard({
    board,
    setBoard,
    persist,
}: {
    board: LeadsByStatus;
    setBoard: (board: LeadsByStatus) => void;
    persist: (leadId: number, status: string, previous: LeadsByStatus) => void;
}): ReactElement {
    const [drag, setDrag] = useState<Drag | null>(null);
    const dragRef = useRef<Drag | null>(null);
    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 8 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    const start = (event: DragStartEvent): void => {
        const id = Number(event.active.id);
        const column = columnOf(board, id);
        const lead = column ? leadsIn(board, column).find((l) => l.id === id) : undefined;
        if (!column || !lead) return;
        dragRef.current = { lead, column, snapshot: board };
        setDrag(dragRef.current);
    };
    const over = ({ active, over: target }: DragOverEvent): void => {
        if (target) setBoard(moveAcross(board, Number(active.id), target.id));
    };
    const finish = (): Drag | null => {
        const current = dragRef.current;
        dragRef.current = null;
        setDrag(null);
        return current;
    };
    const end = ({ active, over: target }: DragEndEvent): void => {
        const begun = finish();
        if (!target || !begun) return;
        const id = Number(active.id);
        const next = reorderWithin(board, id, target.id);
        setBoard(next);
        const column = columnOf(next, id);
        if (column && column !== begun.column) persist(id, column, begun.snapshot);
    };
    const cancel = (): void => {
        const begun = finish();
        if (begun) setBoard(begun.snapshot);
    };

    return (
        <DndContext
            sensors={sensors}
            collisionDetection={closestCorners}
            onDragStart={start}
            onDragOver={over}
            onDragEnd={end}
            onDragCancel={cancel}
        >
            <div className="grid grid-cols-1 gap-4 pb-4 md:grid-cols-2 xl:grid-cols-4">
                {COLUMNS.map((col) => (
                    <div key={col.key} className="min-w-0">
                        <KanbanColumn column={col} leads={leadsIn(board, col.key)} />
                    </div>
                ))}
            </div>
            <DragOverlay dropAnimation={{ duration: 250, easing: 'cubic-bezier(0.18, 0.67, 0.6, 1.22)' }}>
                {drag ? <LeadCard lead={drag.lead} overlay /> : null}
            </DragOverlay>
        </DndContext>
    );
}
