import { useEffect, type RefObject } from 'react';
import { highlightField } from '@/lib/highlightField';

/** The field a link asked for ("?focus=phone") is lit up and focused; the refs object must keep its identity. */
export function useFocusFromLink(focus: string, refs: Record<string, RefObject<HTMLInputElement> | undefined>): void {
    useEffect(() => highlightField(refs[focus]?.current ?? null), [focus, refs]);
}
