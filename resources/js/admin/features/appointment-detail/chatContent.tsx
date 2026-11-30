import type { ReactElement, ReactNode } from 'react';
import * as React from 'react';
import { formatRelative } from '@/admin/lib/formatters';

const TOKEN = /(\*\*[^*\n]+\*\*)|(\[[^\]]+\]\([^)]+\))|(\bhttps?:\/\/[^\s)<>]+)/g;
const IMAGE = /\.(jpe?g|png|gif|webp|heic|heif|avif)(\?|$)/i;

/** One token the AI wrote, at its place in the line: bold, a link, an image or a bare address. */
function token(tok: string, key: string): ReactNode {
    if (tok.startsWith('**')) {
        return (
            <strong key={key} className="font-semibold">
                {tok.slice(2, -2)}
            </strong>
        );
    }
    if (tok.startsWith('[')) {
        const close = tok.indexOf(']');
        return (
            <a key={key} href={tok.slice(close + 2, -1)} target="_blank" rel="noreferrer" className="underline">
                {tok.slice(1, close)}
            </a>
        );
    }
    if (IMAGE.test(tok)) {
        return (
            <a key={key} href={tok} target="_blank" rel="noreferrer" className="mt-1 block">
                <img
                    src={tok}
                    alt="inline"
                    className="max-h-48 rounded-[var(--v2-radius-sm)] border border-[hsl(var(--v2-border))]"
                    loading="lazy"
                />
            </a>
        );
    }
    return (
        <a key={key} href={tok} target="_blank" rel="noreferrer" className="underline">
            {tok}
        </a>
    );
}

/** Inline markdown the AI emits: **bold**, [text](url), bare URLs and image URLs. React nodes, never raw HTML. */
function renderInlineMarkdown(text: string): ReactNode[] {
    const out: ReactNode[] = [];
    let last = 0;
    for (const m of text.matchAll(TOKEN)) {
        if (m.index > last) out.push(text.slice(last, m.index));
        out.push(token(m[0], `t${String(m.index)}`));
        last = m.index + m[0].length;
    }
    if (last < text.length) out.push(text.slice(last));
    return out;
}

const BULLET = /^\s*[•-]\s+/;

/** Each part with where it starts in the text it was split from: a key that stays with the part. */
function withOffsets(parts: string[], separator: number): { part: string; at: number }[] {
    return parts.reduce<{ part: string; at: number }[]>((acc, part) => {
        const prev = acc.at(-1);
        acc.push({ part, at: prev ? prev.at + prev.part.length + separator : 0 });
        return acc;
    }, []);
}

/** One paragraph: a list when every line is a bullet, else lines joined by breaks. */
function Paragraph({ text, first }: { text: string; first: boolean }): ReactElement {
    const lines = text.split(/\n/);
    const keyed = withOffsets(lines, 1).map(({ part, at }) => ({ line: part, at }));
    if (lines.every((l) => BULLET.test(l))) {
        return (
            <ul className={`${first ? '' : 'mt-2'} space-y-0.5`}>
                {keyed.map(({ line, at }) => (
                    <li key={at} className="flex gap-1.5">
                        <span aria-hidden className="select-none">
                            •
                        </span>
                        <span>{renderInlineMarkdown(line.replace(BULLET, ''))}</span>
                    </li>
                ))}
            </ul>
        );
    }
    return (
        <p className={first ? '' : 'mt-2'}>
            {keyed.map(({ line, at }) => (
                <React.Fragment key={at}>
                    {at > 0 ? <br /> : null}
                    {renderInlineMarkdown(line)}
                </React.Fragment>
            ))}
        </p>
    );
}

/**
 * Block-level markdown for chat bubbles: paragraphs split on blank lines, bullet lists ("• " or "- " prefixes), and
 * single-line breaks within a paragraph.
 */
function MessageContent({ content }: { content: string | null | undefined }): ReactElement | null {
    if (!content) return null;
    // Homie writes the company as **[Hometown Workforce]**; the customer's chat shows the name alone.
    const text = content.replace(/\r\n/g, '\n').replace(/\[(Hometown(?: Workforce)?)\](?!\()/gi, '$1');
    const paragraphs = withOffsets(text.split(/\n{2,}/), 2).map(({ part, at }) => ({ para: part, at }));
    return (
        <>
            {paragraphs.map(({ para, at: offset }) => (
                <Paragraph key={offset} text={para} first={offset === 0} />
            ))}
        </>
    );
}

const isHomie = (role: string): boolean => role === 'assistant' || role === 'ai';
export const isCustomer = (role: string): boolean => role === 'user' || role === 'client';

function bubbleLook(role: string): string {
    if (isHomie(role))
        return 'border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-2))] text-[hsl(var(--v2-fg))]';
    if (isCustomer(role)) return 'bg-[hsl(var(--v2-primary))] text-[hsl(var(--v2-fg-on-primary))]';
    return 'border border-[hsl(var(--v2-border))] text-[hsl(var(--v2-fg-muted))] italic';
}

function authorOf(role: string): string {
    if (isHomie(role)) return 'Homie';
    return isCustomer(role) ? 'Customer' : role;
}

/**
 * One message in a conversation on this page, with who wrote it and when under it. Homie's bubble is the soft grey
 * with an edge: in the card's own colour it read as loose text, and in the dark theme the grey alone is 1.06:1 to the
 * card.
 */
export function MessageBubble({
    role,
    content,
    createdAt,
    children,
}: {
    role: string;
    content: string | null | undefined;
    createdAt: string | null;
    children?: ReactNode;
}): ReactElement {
    return (
        <div className={`flex flex-col ${isCustomer(role) ? 'items-end' : 'items-start'}`}>
            <div
                className={`max-w-[80%] rounded-[var(--v2-radius-md)] px-3 py-2 text-sm leading-relaxed ${bubbleLook(role)}`}
            >
                <MessageContent content={content} />
            </div>
            {children}
            <span className="mt-0.5 text-[10px] text-[hsl(var(--v2-fg-subtle))]">
                {authorOf(role)} · {createdAt ? formatRelative(createdAt) : '—'}
            </span>
        </div>
    );
}

/** A scrolling list that fades its bottom edge while there is more below, so a cut line reads as "keep scrolling". */
export function FadingScroll({ className, children }: { className: string; children: ReactNode }): ReactElement {
    const ref = React.useRef<HTMLDivElement>(null);
    const [more, setMore] = React.useState(false);
    const measure = React.useCallback(() => {
        const el = ref.current;
        if (el) setMore(el.scrollTop + el.clientHeight < el.scrollHeight - 4);
    }, []);
    React.useEffect(measure, [measure, children]);
    return (
        <div
            ref={ref}
            onScroll={measure}
            className={`${className} ${more ? '[mask-image:linear-gradient(to_bottom,#000_calc(100%-2.5rem),transparent)]' : ''}`}
        >
            {children}
        </div>
    );
}
