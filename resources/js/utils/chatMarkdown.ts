const LINK_MARK = '%%HOMETOWN_LINK%%';
const BOLD_LINK_MARK = '%%HOMETOWN_BOLD_LINK%%';
const LINK_HTML = '<span class="hometown-link" data-action="open-hometown-profile">Hometown Workforce</span>';
const BOLD_LINK_HTML =
    '<span class="hometown-link" data-action="open-hometown-profile"><strong class="font-bold">Hometown Workforce</strong></span>';

/** Chat text to HTML: **bold**, bullets, numbered lines, line breaks, and the business name as a link. */
export function parseMarkdown(text: string | null | undefined): string {
    if (!text) return '';

    // The name is marked before escaping, so the link markup it becomes is never escaped.
    const marked = text
        .replace(/\*\*\[Hometown Workforce\]\*\*/g, BOLD_LINK_MARK)
        .replace(/\[Hometown Workforce\]/g, LINK_MARK)
        .replace(/Hometown Workforce/g, LINK_MARK);

    return marked
        .replace(/\n{3,}/g, '\n\n')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/\*\*(.+?)\*\*/g, '<strong class="font-bold">$1</strong>')
        .replace(/\n/g, '<br />')
        .replace(/^• /gm, '<span class="block ml-2">•&nbsp;</span>')
        .replace(/^(\d+)\. /gm, '<span class="block ml-2">$1.&nbsp;</span>')
        .replace(/<br \/><br \/>/g, '<div class="h-2"></div>')
        .replaceAll(BOLD_LINK_MARK, BOLD_LINK_HTML)
        .replaceAll(LINK_MARK, LINK_HTML);
}
