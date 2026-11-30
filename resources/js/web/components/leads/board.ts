import { arrayMove } from '@dnd-kit/sortable';
import type { CrmLead, LeadsByStatus } from '@/types/crm';

/** The pipeline's stages, left to right. */
export const COLUMNS = [
    { key: 'new', label: 'New' },
    { key: 'qualifying', label: 'Qualifying' },
    { key: 'qualified', label: 'Qualified' },
    { key: 'converted', label: 'Converted' },
] as const;

export type Column = (typeof COLUMNS)[number];
type Id = string | number;

const COLUMN_KEYS = new Set<string>(COLUMNS.map((c) => c.key));

const isColumn = (id: Id): id is string => typeof id === 'string' && COLUMN_KEYS.has(id);

/** Each stage with its leads, empty where the server had none. */
export function boardOf(raw: LeadsByStatus): LeadsByStatus {
    return Object.fromEntries(COLUMNS.map((c) => [c.key, raw[c.key] ?? []]));
}

export function leadsIn(board: LeadsByStatus, column: string): CrmLead[] {
    return board[column] ?? [];
}

/** The stage a lead is in. */
export function columnOf(board: LeadsByStatus, leadId: Id): string | null {
    const id = Number(leadId);
    return Object.entries(board).find(([, leads]) => leads.some((l) => l.id === id))?.[0] ?? null;
}

/** Where a drop lands: a stage itself, or the stage of the card it is over. */
function targetOf(board: LeadsByStatus, overId: Id): string | null {
    return isColumn(overId) ? overId : columnOf(board, overId);
}

/** The lead moved to another stage: beside the card it was dropped on, or at the end of the stage. */
export function moveAcross(board: LeadsByStatus, leadId: number, overId: Id, at?: 'end'): LeadsByStatus {
    const from = columnOf(board, leadId);
    const to = targetOf(board, overId);
    const lead = from ? leadsIn(board, from).find((l) => l.id === leadId) : undefined;
    if (!from || !to || to === from || !lead) return board;
    const target = [...leadsIn(board, to)];
    const beside = at === 'end' || isColumn(overId) ? -1 : target.findIndex((l) => l.id === overId);
    target.splice(beside >= 0 ? beside : target.length, 0, { ...lead, status: to as CrmLead['status'] });
    return { ...board, [from]: leadsIn(board, from).filter((l) => l.id !== leadId), [to]: target };
}

/** The lead dropped on another card of its own stage takes that card's place. */
export function reorderWithin(board: LeadsByStatus, leadId: number, overId: Id): LeadsByStatus {
    const column = columnOf(board, leadId);
    if (!column || isColumn(overId) || targetOf(board, overId) !== column) return board;
    const list = leadsIn(board, column);
    const from = list.findIndex((l) => l.id === leadId);
    const to = list.findIndex((l) => l.id === overId);
    return from === -1 || to === -1 || from === to ? board : { ...board, [column]: arrayMove(list, from, to) };
}

export function daysSince(dateStr: string): number {
    return Math.max(0, Math.floor((Date.now() - new Date(dateStr).getTime()) / 86_400_000));
}

/** How long a lead has waited, in amber and then red while it still waits on the pro. */
export function agePillClasses(days: number, status: CrmLead['status']): string {
    if (['converted', 'unqualified', 'lost'].includes(status)) return 'bg-muted text-muted-foreground';
    if (days > 14) return 'bg-rose-500/10 text-rose-600 dark:text-rose-400';
    if (days > 7) return 'bg-muted text-amber-600 dark:text-amber-400';
    return 'bg-muted text-muted-foreground';
}
