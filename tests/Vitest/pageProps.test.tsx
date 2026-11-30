import { describe, it, expect, afterEach } from 'vitest';
import { renderHook } from '@testing-library/react';
import { usePageProps } from '@/hooks/usePageProps';

// The pro's calendar read its props with a fallback written in place, { global: {} }: a new
// object each render, so the hook parsed the attribute again each render and the page's effect
// set its events, rendered, and set them again without end.
describe('page props', () => {
    afterEach(() => document.getElementById('web-app')?.remove());

    it('hands back the same value on every render, whatever fallback is written in place', () => {
        const el = document.createElement('div');
        el.id = 'web-app';
        el.dataset['availability'] = JSON.stringify({
            global: {},
            dates: [{ id: 1, date: '2026-10-06', is_active: true }],
        });
        document.body.appendChild(el);

        const { result, rerender } = renderHook(() => usePageProps('availability', { global: {} }));
        const first = result.current;
        rerender();
        rerender();

        expect(result.current).toBe(first);
    });

    it('keeps the fallback it started with when the page sends nothing', () => {
        const { result, rerender } = renderHook(() => usePageProps<number[]>('payments', []));
        const first = result.current;
        rerender();

        expect(result.current).toBe(first);
    });
});
