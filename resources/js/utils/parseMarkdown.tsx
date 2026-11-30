import { useEffect, useRef } from 'react';
import { parseMarkdown } from './chatMarkdown';

interface MarkdownTextProps {
    text: string | null | undefined;
    className?: string | undefined;
    onHometownClick?: (() => void) | undefined;
}

function linkClicked(target: EventTarget | null, root: HTMLElement): boolean {
    for (let node = target instanceof Element ? target : null; node && node !== root; node = node.parentElement) {
        if (node.classList.contains('hometown-link')) return true;
    }
    return false;
}

/** Chat text with its markup; the business name opens the profile when a handler is given. */
export function MarkdownText({ text, className = '', onHometownClick }: MarkdownTextProps): React.JSX.Element {
    const ref = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const element = ref.current;
        if (!element || !onHometownClick) return undefined;

        const handler = (event: MouseEvent): void => {
            if (!linkClicked(event.target, element)) return;
            event.preventDefault();
            event.stopPropagation();
            onHometownClick();
        };
        element.addEventListener('click', handler);
        element.querySelectorAll('.hometown-link').forEach((link) => {
            link.classList.add('text-foreground', 'underline', 'underline-offset-2', 'cursor-pointer');
        });

        return () => {
            element.removeEventListener('click', handler);
        };
    }, [onHometownClick, text]);

    return (
        <div
            ref={ref}
            className={`whitespace-normal ${className}`}
            // eslint-disable-next-line @eslint-react/dom-no-dangerously-set-innerhtml -- parseMarkdown escapes the text before it adds its own tags
            dangerouslySetInnerHTML={{ __html: parseMarkdown(text) }}
        />
    );
}
