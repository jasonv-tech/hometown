/**
 * A US number shaped as it is typed: "6015550" reads "(601) 555-0". Deleting a
 * bracket or a dash deletes the digit before it, or the mask would put it back.
 * A number that starts with + and another country code is left as typed.
 */
export function maskPhone(next: string, previous = ''): string {
    if (/^\s*\+(?!1)/.test(next)) return next;
    let digits = next.replace(/\D/g, '');
    const before = previous.replace(/\D/g, '');
    if (next.length < previous.length && digits === before) digits = digits.slice(0, -1);
    if (digits.length === 11 && digits.startsWith('1')) digits = digits.slice(1);
    digits = digits.slice(0, 10);
    if (digits.length === 0) return '';
    if (digits.length < 4) return `(${digits}`;
    if (digits.length < 7) return `(${digits.slice(0, 3)}) ${digits.slice(3)}`;
    return `(${digits.slice(0, 3)}) ${digits.slice(3, 6)}-${digits.slice(6)}`;
}

/** A customer known only by the number they texted from: the server names them by it, "(601) 555-3004". */
export function isOnlyANumber(name: string): boolean {
    return /^[\d\s()+.-]+$/.test(name.trim());
}
