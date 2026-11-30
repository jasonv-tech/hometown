/** What the playground sends and shows. */
export interface Region {
    code: string;
    name: string;
    currency: string;
    default_locale: string;
}

export interface Photo {
    name: string;
    mime: string;
    data: string;
}

export interface Answer {
    status: number;
    headers: Record<string, string>;
    body: unknown;
}

export interface Draft {
    text: string;
    photos: Photo[];
    region: string;
    locale: string;
    mode: 'sync' | 'async';
}

export const MAX_PHOTOS = 4;

/** The estimate request the draft makes, as the API takes it. */
export function requestBody(draft: Draft): Record<string, unknown> {
    const input =
        draft.photos.length > 0
            ? {
                  images: draft.photos.map((p) => ({ data: p.data, mime: p.mime })),
                  ...(draft.text.trim() === '' ? {} : { text: draft.text }),
              }
            : { text: draft.text };
    return { input, region: draft.region, locale: draft.locale, mode: draft.mode };
}

/** The same request as a curl command; photos are shortened so the command stays readable. */
export function curlFor(host: string, draft: Draft): string {
    const body = requestBody(draft);
    const shown =
        draft.photos.length === 0
            ? body
            : {
                  ...body,
                  input: {
                      ...(body['input'] as object),
                      images: draft.photos.map((p) => ({ data: '<base64 of ' + p.name + '>', mime: p.mime })),
                  },
              };
    return [
        `curl https://${host}/v1/estimates`,
        '  -H "Authorization: Bearer hw_test_<your_key>"',
        '  -H "Idempotency-Key: $(uuidgen)"',
        '  -H "Content-Type: application/json"',
        `  -d '${JSON.stringify(shown)}'`,
    ].join(' \\\n');
}

export function readPhoto(file: File): Promise<Photo> {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => {
            const url = typeof reader.result === 'string' ? reader.result : '';
            resolve({ name: file.name, mime: file.type, data: url.slice(url.indexOf(',') + 1) });
        };
        reader.onerror = () => {
            reject(new Error(file.name));
        };
        reader.readAsDataURL(file);
    });
}

export type AnswerStatus = 'priced' | 'needs_detail' | 'unsupported' | 'unclear' | 'processing' | 'failed';

export interface AnswerSummary {
    status: AnswerStatus | null;
    price: { min: number; max: number; currency: string } | null;
    question: string | null;
}

const STATUSES: readonly AnswerStatus[] = ['priced', 'needs_detail', 'unsupported', 'unclear', 'processing', 'failed'];

const field = (body: unknown, name: string): unknown =>
    typeof body === 'object' && body !== null && name in body ? (body as Record<string, unknown>)[name] : undefined;

/** What the top of the answer shows: the estimate's status, its price range in minor units, and the question it asks. */
export function summaryOf(body: unknown): AnswerSummary {
    const status = field(body, 'status');
    const price = field(body, 'price');
    const min = field(price, 'min_cents');
    const max = field(price, 'max_cents');
    const currency = field(body, 'currency');
    const question = field(field(body, 'question'), 'text') ?? field(body, 'question');
    return {
        status: STATUSES.find((s) => s === status) ?? null,
        price:
            typeof min === 'number' && typeof max === 'number' && typeof currency === 'string'
                ? { min, max, currency }
                : null,
        question: typeof question === 'string' && question !== '' ? question : null,
    };
}

/** The breakdown lines of an answer, when it has them. */
export function stepsOf(body: unknown): string[] {
    if (typeof body !== 'object' || body === null || !('steps' in body) || !Array.isArray(body.steps)) return [];
    return body.steps
        .map((s: unknown) => (typeof s === 'object' && s !== null && 'text' in s ? String(s.text) : ''))
        .filter((s) => s !== '');
}
