import { describe, expect, it } from 'vitest';
import { formatCurrency } from '@/lib/formatters';

describe('formatCurrency', () => {
    it('keeps dollars in en-US when nothing else is said', () => {
        expect(formatCurrency(1250)).toBe('$1,250.00');
        expect(formatCurrency(null)).toBe('$0.00');
    });

    it('writes each currency the way the reader writes numbers', () => {
        expect(formatCurrency(1250, 'EUR', 'es-ES')).toBe('1250,00 €');
        expect(formatCurrency(12500, 'EUR', 'es-ES')).toBe('12.500,00 €');
        expect(formatCurrency(1250, 'MXN', 'es-MX')).toBe('$1,250.00');
        expect(formatCurrency(1250, 'MXN', 'en-US')).toBe('MX$1,250.00');
        expect(formatCurrency(1250, 'GBP', 'en-GB')).toBe('£1,250.00');
    });
});
