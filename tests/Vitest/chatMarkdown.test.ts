import { describe, expect, it } from 'vitest';
import { parseMarkdown } from '@/utils/chatMarkdown';

describe('parseMarkdown', () => {
    it('makes a paragraph break one gap, however many blank lines Homie wrote', () => {
        expect(parseMarkdown('Friday works.\n\nI can come at 9.')).toBe(
            'Friday works.<div class="h-2"></div>I can come at 9.',
        );
        expect(parseMarkdown('Friday works.\n\n\n\nI can come at 9.')).toBe(
            'Friday works.<div class="h-2"></div>I can come at 9.',
        );
    });

    it('keeps a single line break and escapes what it is given', () => {
        expect(parseMarkdown('Line one\nLine <two>')).toBe('Line one<br />Line &lt;two&gt;');
    });
});
