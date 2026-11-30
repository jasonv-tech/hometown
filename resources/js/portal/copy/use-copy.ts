import en from './developer.en.json';
import es from './developer.es.json';

/**
 * The developer portal's words in English and Spanish. Every key exists in both catalogs (a Vitest test
 * holds them equal), and `{name}` in a text is filled from the values passed with the key.
 */

export type CopyKey = keyof typeof en;
export type Translate = (key: CopyKey, values?: Record<string, string | number>) => string;
export type Language = 'en' | 'es';

const catalogs: Record<Language, Record<CopyKey, string>> = { en, es };

/** Whether the catalogs have a text for this key, for keys built from data such as an event type. */
export function hasCopy(key: string): key is CopyKey {
    return Object.hasOwn(en, key);
}

/** Spanish for anyone whose account reads in Spanish, English for everyone else. */
export function languageOf(language: string | null | undefined): Language {
    return language?.toLowerCase().startsWith('es') === true ? 'es' : 'en';
}

export function translator(language: Language): Translate {
    const catalog = catalogs[language];
    return (key, values) =>
        catalog[key].replace(/\{(\w+)\}/g, (whole, name: string) => {
            const value = values?.[name];
            return value === undefined ? whole : String(value);
        });
}

/** The locale numbers and dates are written in, from the account's language. */
export function localeOf(language: Language): string {
    return language === 'es' ? 'es-MX' : 'en-US';
}
