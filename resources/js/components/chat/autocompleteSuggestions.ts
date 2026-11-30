import { readJson } from '@/lib/json';
import { searchLocalServices } from '@/data/homeServices';

export interface Suggestion {
    text: string;
    source: 'local' | 'ai';
}

/** Five minutes; at most fifty queries, the oldest dropped first. */
const CACHE_TTL = 5 * 60 * 1000;
const CACHE_SIZE = 50;
const suggestionCache = new Map<string, { suggestions: Suggestion[]; timestamp: number }>();

function cached(key: string): Suggestion[] | null {
    const entry = suggestionCache.get(key);
    if (!entry) return null;
    if (Date.now() - entry.timestamp > CACHE_TTL) {
        suggestionCache.delete(key);
        return null;
    }
    return entry.suggestions;
}

function remember(key: string, suggestions: Suggestion[]): void {
    if (suggestionCache.size >= CACHE_SIZE) {
        const oldestKey = suggestionCache.keys().next().value;
        if (oldestKey) suggestionCache.delete(oldestKey);
    }
    suggestionCache.set(key, { suggestions, timestamp: Date.now() });
}

/** The server's suggestions for what the customer is typing; none when it cannot say. */
async function serverSuggestions(query: string, limit: number, signal: AbortSignal): Promise<Suggestion[]> {
    const cacheKey = `${query}:ai:${String(limit)}`;
    const hit = cached(cacheKey);
    if (hit) return hit;
    try {
        const response = await fetch(
            `/portal/chat/autocomplete?q=${encodeURIComponent(query)}&mode=ai&limit=${String(limit)}`,
            { credentials: 'include', signal },
        );
        if (!response.ok) return [];
        const suggestions = (await readJson<{ suggestions?: Suggestion[] }>(response)).suggestions ?? [];
        remember(cacheKey, suggestions);
        return suggestions;
    } catch {
        return [];
    }
}

export function localSuggestions(query: string, limit: number): Suggestion[] {
    return searchLocalServices(query, limit).map((text) => ({ text, source: 'local' }));
}

/** Three local matches first, then the server's, without repeating one; five in all. */
export async function combinedSuggestions(query: string, signal: AbortSignal): Promise<Suggestion[]> {
    const fromServer = await serverSuggestions(query, 5, signal);
    const combined = localSuggestions(query, 3);
    const seen = new Set(combined.map((s) => s.text.toLowerCase()));
    for (const result of fromServer) {
        if (seen.has(result.text.toLowerCase())) continue;
        combined.push(result);
        seen.add(result.text.toLowerCase());
    }
    return combined.slice(0, 5);
}
