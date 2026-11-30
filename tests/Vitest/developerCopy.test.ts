import { describe, expect, it } from 'vitest';
import en from '@/portal/copy/developer.en.json';
import es from '@/portal/copy/developer.es.json';
import { hasCopy, languageOf, translator } from '@/portal/copy/use-copy';

const placeholders = (text: string): string[] => [...text.matchAll(/\{(\w+)\}/g)].map((m) => m[1] ?? '').sort();

describe('the developer portal copy', () => {
    it('has every key in English and in Spanish, none empty', () => {
        expect(Object.keys(es).sort()).toEqual(Object.keys(en).sort());
        for (const catalog of [en, es]) {
            for (const text of Object.values(catalog)) expect(text.trim()).not.toBe('');
        }
    });

    it('fills the same placeholders in both languages', () => {
        for (const [key, text] of Object.entries(en)) {
            expect(placeholders(es[key as keyof typeof es]), key).toEqual(placeholders(text));
        }
    });

    it('reads Spanish for any Spanish account and English for the rest', () => {
        expect(languageOf('es')).toBe('es');
        expect(languageOf('es-MX')).toBe('es');
        expect(languageOf('en')).toBe('en');
        expect(languageOf(null)).toBe('en');
        expect(translator('es')('keys.addressesTitle', { name: 'Servidor' })).toBe('Direcciones de Servidor');
        expect(translator('en')('keys.addressesTitle')).toBe('Addresses of {name}');
    });

    it('knows the activity types the server sends', () => {
        for (const type of [
            'key.created',
            'key.rotated',
            'key.revoked',
            'key.paused',
            'key.resumed',
            'key.anomaly',
            'key.new_country',
            'key.cidrs_changed',
            'account.created',
            'account.retention_changed',
            'account.task_rate_set',
            'account.task_rate_removed',
            'account.records_exported',
            'account.records_deleted',
        ]) {
            expect(hasCopy(`activity.${type}`), type).toBe(true);
        }
        expect(hasCopy('activity.key.unknown')).toBe(false);
    });
});
