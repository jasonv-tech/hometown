import services from './homeServices.json';

interface HomeService {
    keyword: string;
    variations: string[];
    category: string;
}

export interface CustomerPlace {
    zipcode?: string | null;
    town?: string | null;
    state?: string | null;
}

const HOME_SERVICES: readonly HomeService[] = services;

const SENTENCE_SHAPES: readonly (readonly [readonly string[], (text: string) => string])[] = [
    [['repair', 'fix'], (text) => `I need ${text} service`],
    [['installation', 'install'], (text) => `I need ${text}`],
    [['cleaning', 'clean'], (text) => `I need ${text} service`],
    [['replacement', 'replace'], (text) => `I need ${text}`],
    [['not working', 'broken'], (text) => `My ${text}`],
    [['leak'], (text) => `I have a ${text} that needs repair`],
    [['clog'], (text) => `I have a ${text} that needs to be cleared`],
];

const ALREADY_A_SENTENCE = ['i need', 'my ', 'i have', 'can you'];

function keywordScore(keyword: string, query: string): number | null {
    if (keyword === query) return 100;
    if (keyword.startsWith(query)) return 80;
    if (keyword.includes(query)) return 60;
    return null;
}

function variationScore(variation: string, query: string, words: readonly string[]): number | null {
    if (variation.startsWith(query)) return 70;
    if (variation.includes(query)) return 40;
    const matched = words.filter((word) => variation.includes(word)).length;
    return matched > 0 ? (matched / words.length) * 30 : null;
}

function scoredMatches(
    service: HomeService,
    query: string,
    words: readonly string[],
): { text: string; score: number }[] {
    const whole = keywordScore(service.keyword.toLowerCase(), query);
    if (whole !== null) {
        return service.variations.map((text) => ({ text, score: whole }));
    }

    return service.variations.flatMap((text) => {
        const score = variationScore(text.toLowerCase(), query, words);
        return score === null ? [] : [{ text, score }];
    });
}

export function searchLocalServices(query: string, limit = 5): string[] {
    const normalized = query.toLowerCase().trim();
    if (normalized.length < 2) return [];
    const words = normalized.split(/\s+/);

    const seen = new Set<string>();
    const results = HOME_SERVICES.flatMap((service) => scoredMatches(service, normalized, words)).filter(({ text }) => {
        const key = text.toLowerCase();
        if (seen.has(key)) return false;
        seen.add(key);
        return true;
    });

    return results
        .sort((a, b) => b.score - a.score)
        .slice(0, limit)
        .map((result) => result.text);
}

function placePrefix(place: CustomerPlace | null): string {
    if (place?.zipcode) return `I'm at ${place.zipcode} and`;
    if (place?.town && place.state) return `I'm in ${place.town}, ${place.state} and`;
    if (place?.town) return `I'm in ${place.town} and`;
    return '';
}

function withPlace(prefix: string, sentence: string): string {
    return prefix ? `${prefix} ${sentence.charAt(0).toLowerCase()}${sentence.slice(1)}` : sentence;
}

export function buildPromptFromSuggestion(text: string, place: CustomerPlace | null = null): string {
    const lower = text.toLowerCase();
    if (lower.startsWith("i'm at") || lower.startsWith("i'm in")) return text;

    const prefix = placePrefix(place);
    if (ALREADY_A_SENTENCE.some((start) => lower.startsWith(start))) return withPlace(prefix, text);

    const shape = SENTENCE_SHAPES.find(([cues]) => cues.some((cue) => lower.includes(cue)));
    return withPlace(prefix, shape ? shape[1](text) : `I need help with ${text}`);
}
