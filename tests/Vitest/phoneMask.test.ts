import { describe, expect, it } from 'vitest';
import { maskPhone } from '@/lib/phone';

describe('maskPhone', () => {
    it('shapes a US number as it is typed', () => {
        expect(maskPhone('6')).toBe('(6');
        expect(maskPhone('6015')).toBe('(601) 5');
        expect(maskPhone('6015550143')).toBe('(601) 555-0143');
        expect(maskPhone('+1 601 555 0143')).toBe('(601) 555-0143');
        expect(maskPhone('601555014399')).toBe('(601) 555-0143');
    });

    it('lets a backspace over a bracket or a dash take the digit before it', () => {
        expect(maskPhone('(601) 555-014', '(601) 555-0143')).toBe('(601) 555-014');
        expect(maskPhone('(601) 555', '(601) 555-')).toBe('(601) 55');
        expect(maskPhone('(601', '(601) ')).toBe('(60');
    });

    it('leaves another country and an empty field alone', () => {
        expect(maskPhone('+44 20 7946 0958')).toBe('+44 20 7946 0958');
        expect(maskPhone('')).toBe('');
    });
});
