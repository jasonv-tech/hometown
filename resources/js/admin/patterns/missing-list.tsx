import type { ReactElement } from 'react';
import * as React from 'react';

/** "Service area" in a sentence is "service area"; "ZIP code" keeps its capitals. */
function inASentence(item: string): string {
    return /^[A-Z][a-z]/.test(item) ? item.charAt(0).toLowerCase() + item.slice(1) : item;
}

/**
 * What a pro still lacks, written the same way in the queue, the pro's page and
 * the approve dialog: "service area, ZIP code, trade", each item whole on its line.
 */
export function MissingList({
    items,
    sentence = false,
}: {
    items: string[];
    /** "a, b and c", inside a sentence. */ sentence?: boolean;
}): ReactElement {
    return (
        <>
            {items.map((m, i) => (
                <React.Fragment key={m}>
                    {i === 0 ? '' : sentence && i === items.length - 1 ? ' and ' : ', '}
                    <span className="whitespace-nowrap">{inASentence(m)}</span>
                </React.Fragment>
            ))}
        </>
    );
}
