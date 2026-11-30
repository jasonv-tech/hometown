export interface Job {
    id: number;
    service_title: string | null;
    status: string;
    scheduled_at: string | null;
    price: number | null;
    past_due: boolean;
}

export interface TimelineEntry {
    id: number;
    kind: string;
    summary: string;
    occurred_at: string | null;
}

export interface Note {
    id: number;
    body: string;
    pinned: boolean;
    author: string | null;
    created_at: string | null;
}
