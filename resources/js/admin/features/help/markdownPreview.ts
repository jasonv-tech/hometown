// Quotes too: a link's address goes inside href="…", and a " in it would end the attribute and start another.
const esc = (s: string): string =>
    s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');

function inline(s: string): string {
    return (
        esc(s)
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/(?<![\w/])`([^`]+)`/g, '<code>$1</code>')
            // The line was escaped above, quotes included, so the address can't leave its attribute.
            .replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (...[, text, url]: string[]) =>
                /^(https?:\/\/|\/)/i.test(url ?? '') ? `<a href="${url ?? ''}">${text ?? ''}</a>` : (text ?? ''),
            )
    );
}

const HEADINGS: [RegExp, string][] = [
    [/^### (.+)$/, 'h3'],
    [/^## (.+)$/, 'h2'],
    [/^# (.+)$/, 'h1'],
];

/** Builds the HTML line by line, closing a list or paragraph when something else starts. */
class Writer {
    readonly out: string[] = [];
    private inList = false;
    private inPara = false;

    closeAll(): void {
        this.closeList();
        this.closePara();
    }

    heading(tag: string, text: string): void {
        this.closeAll();
        this.out.push(`<${tag}>${inline(text)}</${tag}>`);
    }

    item(text: string): void {
        this.closePara();
        if (!this.inList) this.out.push('<ul>');
        this.inList = true;
        this.out.push(`<li>${inline(text)}</li>`);
    }

    text(line: string): void {
        this.closeList();
        this.out.push(this.inPara ? ' ' : '<p>');
        this.inPara = true;
        this.out.push(inline(line));
    }

    private closeList(): void {
        if (this.inList) this.out.push('</ul>');
        this.inList = false;
    }

    private closePara(): void {
        if (this.inPara) this.out.push('</p>');
        this.inPara = false;
    }
}

function writeLine(w: Writer, t: string): void {
    if (!t) {
        w.closeAll();
        return;
    }
    for (const [pattern, tag] of HEADINGS) {
        const m = pattern.exec(t);
        if (m?.[1]) {
            w.heading(tag, m[1]);
            return;
        }
    }
    const item = /^[-*] (.+)$/.exec(t);
    if (item?.[1]) w.item(item[1]);
    else w.text(t);
}

/**
 * Cheap client-side preview that mirrors HelpMarkdown.php for the common cases (H1/H2/H3, paragraphs, bullets,
 * **bold**, `code`, links). The server-cached body_html is the source of truth on save.
 */
export function localPreview(md: string): string {
    const w = new Writer();
    for (const line of md.replace(/\r\n/g, '\n').split('\n')) writeLine(w, line.trim());
    w.closeAll();
    return w.out.join('');
}
