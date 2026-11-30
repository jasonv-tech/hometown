import { describe, it, expect } from 'vitest';
import { localPreview } from '@/admin/features/help/markdownPreview';

// The preview escaped <, > and & but not quotes, so a link's address could close
// its href and add an attribute of its own to the admin's page.
describe('the help article preview', () => {
    it('keeps a link address inside its attribute', () => {
        const html = localPreview('[click](https://example.com"onmouseover="alert(1))');
        const link = new DOMParser().parseFromString(html, 'text/html').querySelector('a');

        // One attribute, with the quotes inside its value, not a second attribute beside it.
        expect(link?.getAttributeNames()).toEqual(['href']);
        expect(link?.getAttribute('href')).toBe('https://example.com"onmouseover="alert(1');
    });

    it('still turns a plain link into a link', () => {
        expect(localPreview('[Help](/help/getting-started)')).toContain('<a href="/help/getting-started">Help</a>');
    });
});
