import type { ReactNode } from 'react';
import {
    AlertTriangle,
    Briefcase,
    Calendar,
    FileText,
    Lightbulb,
    MessageSquare,
    Receipt,
    Target,
    TrendingUp,
    Users,
} from 'lucide-react';
import { csrfToken } from '@/lib/csrf';
import { readJson, readJsonOrNull } from '@/lib/json';

export interface SuggestionChip {
    label: string;
    icon: string;
    prompt: string;
}

export interface RichCard {
    type: 'project' | 'customer' | 'quote' | 'stat' | 'text' | 'appointment' | 'invoice' | 'lead' | 'tip';
    title: string;
    subtitle?: string;
    status?: string;
    value?: string;
    href?: string;
    icon_name?: string;
}

export interface ChatMessage {
    id: string;
    role: 'user' | 'assistant';
    text: string;
    cards?: RichCard[];
    timestamp: Date;
}

export const ICON_MAP: Record<string, ReactNode> = {
    briefcase: <Briefcase className="h-4 w-4" />,
    receipt: <Receipt className="h-4 w-4" />,
    users: <Users className="h-4 w-4" />,
    calendar: <Calendar className="h-4 w-4" />,
    'trending-up': <TrendingUp className="h-4 w-4" />,
    'file-text': <FileText className="h-4 w-4" />,
    target: <Target className="h-4 w-4" />,
    lightbulb: <Lightbulb className="h-4 w-4" />,
    'alert-triangle': <AlertTriangle className="h-4 w-4" />,
    'message-square': <MessageSquare className="h-4 w-4" />,
};

export const SUGGESTION_ICON_MAP: Record<string, ReactNode> = {
    briefcase: <Briefcase className="h-3.5 w-3.5" />,
    receipt: <Receipt className="h-3.5 w-3.5" />,
    users: <Users className="h-3.5 w-3.5" />,
    calendar: <Calendar className="h-3.5 w-3.5" />,
    'trending-up': <TrendingUp className="h-3.5 w-3.5" />,
    'file-text': <FileText className="h-3.5 w-3.5" />,
    target: <Target className="h-3.5 w-3.5" />,
    lightbulb: <Lightbulb className="h-3.5 w-3.5" />,
    'alert-triangle': <AlertTriangle className="h-3.5 w-3.5" />,
};

function getTimeOfDaySuggestions(): SuggestionChip[] {
    const h = new Date().getHours();
    if (h < 12) {
        return [
            { label: "Today's schedule", icon: 'calendar', prompt: "What's on my schedule today?" },
            { label: 'Urgent tasks', icon: 'alert-triangle', prompt: 'Any urgent tasks I should handle?' },
            { label: 'Active jobs', icon: 'briefcase', prompt: 'Show me my active jobs' },
            { label: 'Business tips', icon: 'lightbulb', prompt: 'Give me tips to grow my business' },
        ];
    }
    if (h < 17) {
        return [
            { label: 'Sales this month', icon: 'trending-up', prompt: 'How are my sales this month?' },
            { label: 'Pending invoices', icon: 'receipt', prompt: 'Which invoices are unpaid?' },
            { label: 'Active jobs', icon: 'briefcase', prompt: 'Show me my active jobs' },
            { label: 'Pipeline deals', icon: 'target', prompt: 'Show me my pipeline summary' },
        ];
    }
    return [
        { label: "Today's summary", icon: 'briefcase', prompt: "Give me a summary of today's work" },
        { label: "Tomorrow's schedule", icon: 'calendar', prompt: "What's on my schedule tomorrow?" },
        { label: 'Sales this month', icon: 'trending-up', prompt: 'How are my sales this month?' },
        { label: 'Business tips', icon: 'lightbulb', prompt: 'Give me tips to grow my business' },
    ];
}

export const FALLBACK_SUGGESTIONS: SuggestionChip[] = getTimeOfDaySuggestions();

export const statusColors: Record<string, string> = {
    in_progress: 'bg-info/10 text-info-ink',
    confirmed: 'bg-success/10 text-success-ink',
    pending: 'bg-muted text-warning-ink',
    sent: 'bg-muted text-warning-ink',
    viewed: 'bg-info/10 text-info-ink',
    overdue: 'bg-destructive/10 text-danger-ink',
    new: 'bg-muted text-foreground',
    qualifying: 'bg-info/10 text-info-ink',
    approved: 'bg-success/10 text-success-ink',
    declined: 'bg-destructive/10 text-danger-ink',
    completed: 'bg-success/10 text-success-ink',
};

/** Asks the assistant, with the conversation so far; throws when the server does not answer. */
export async function queryAssistant(
    message: string,
    history: { role: string; content: string }[],
): Promise<{ text: string; cards?: RichCard[] }> {
    const res = await fetch('/portal/contractor/api/assistant/query', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ message, history }),
    });
    if (!res.ok) throw new Error(`Assistant request failed: ${String(res.status)}`);
    return readJson<{ text: string; cards?: RichCard[] }>(res);
}

/** The server's suggestions for this pro, or the ones for the time of day. */
export async function fetchSuggestions(): Promise<SuggestionChip[]> {
    try {
        const res = await fetch('/portal/contractor/api/assistant/suggestions', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) return FALLBACK_SUGGESTIONS;
        const data = await readJsonOrNull<{ suggestions?: SuggestionChip[] }>(res);
        return data?.suggestions?.length ? data.suggestions : FALLBACK_SUGGESTIONS;
    } catch {
        return FALLBACK_SUGGESTIONS;
    }
}
