import { describe, expect, it } from 'vitest';
import { buildPromptFromSuggestion, searchLocalServices } from '@/data/homeServices';

describe('the autocomplete that suggests a service while the customer types', () => {
    it('ranks an exact keyword first, then what starts with it', () => {
        expect(searchLocalServices('sink', 3)).toEqual(['sink repair', 'sink leak', 'sink installation']);
        expect(searchLocalServices('fauc', 2)).toEqual(['faucet repair', 'faucet leak']);
    });

    it('needs two letters before it suggests anything', () => {
        expect(searchLocalServices('s')).toEqual([]);
        expect(searchLocalServices('  ')).toEqual([]);
    });

    it('turns a short suggestion into a sentence, with where the customer is when known', () => {
        expect(buildPromptFromSuggestion('sink repair')).toBe('I need sink repair service');
        expect(buildPromptFromSuggestion('toilet clog')).toBe('I have a toilet clog that needs to be cleared');
        expect(buildPromptFromSuggestion('pipe leak', { zipcode: '39503' })).toBe(
            "I'm at 39503 and i have a pipe leak that needs repair",
        );
        expect(buildPromptFromSuggestion('My dryer is broken', { town: 'Gulfport', state: 'MS' })).toBe(
            "I'm in Gulfport, MS and my dryer is broken",
        );
        expect(buildPromptFromSuggestion("I'm at 39503 and my sink leaks", { zipcode: '1' })).toBe(
            "I'm at 39503 and my sink leaks",
        );
    });
});
