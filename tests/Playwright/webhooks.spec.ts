import { expect, test, type APIRequestContext } from '@playwright/test';
import { WebhookReceiver, verifyHometownSignature } from './fixtures/webhook-receiver';

/**
 * Walk 3 of the E3 rail on a running API: rejected URLs with their cause, a test event checked in four
 * steps, sandbox:async and sandbox:failed with their events, a rotation signed twice, and a redelivery.
 * Needs PLAYWRIGHT_API_URL (the /v1 root) and PLAYWRIGHT_TEST_KEY, with PLATFORM_WEBHOOKS_ALLOW_LOOPBACK on.
 */

const api = process.env['PLAYWRIGHT_API_URL'] ?? '';
const key = process.env['PLAYWRIGHT_TEST_KEY'] ?? '';

test.skip(api === '' || key === '', 'needs PLAYWRIGHT_API_URL and PLAYWRIGHT_TEST_KEY');
test.describe.configure({ mode: 'serial' });

const receiver = new WebhookReceiver();
let receiverUrl = '';
let endpoint = '';

const call = (
    request: APIRequestContext,
    method: 'get' | 'post' | 'patch' | 'delete',
    path: string,
    data?: Record<string, unknown>,
) =>
    request[method](`${api}/${path}`, {
        headers: { Authorization: `Bearer ${key}`, 'Idempotency-Key': crypto.randomUUID(), Accept: 'application/json' },
        ...(data ? { data } : {}),
    });

test.beforeAll(async () => {
    receiverUrl = await receiver.start();
});

test.afterAll(async ({ request }) => {
    if (endpoint !== '') await call(request, 'delete', `webhook_endpoints/${endpoint}`);
    await receiver.stop();
});

test('a URL Hometown will not deliver to is refused with its cause', async ({ request }) => {
    for (const [url, detail] of [
        ['http://example.com/hooks', 'The URL must use HTTPS.'],
        ['https://10.0.0.1/hooks', '10.0.0.1 is not a public address.'],
        ['https://169.254.169.254/latest', '169.254.169.254 is not a public address.'],
    ] as const) {
        const res = await call(request, 'post', 'webhook_endpoints', { url, events: ['estimate.completed'] });
        expect(res.status()).toBe(422);
        expect(await res.json()).toMatchObject({ code: 'webhook_url_rejected', param: 'url', detail });
    }
});

test('a test event arrives signed and passes the four steps', async ({ request }) => {
    const created = await call(request, 'post', 'webhook_endpoints', {
        url: receiverUrl,
        description: 'local walk',
        events: ['estimate.completed', 'estimate.failed'],
    });
    expect(created.status()).toBe(201);
    const body = (await created.json()) as { id: string; secret: string };
    endpoint = body.id;
    receiver.trust(body.secret);

    const sent = await call(request, 'post', `webhook_endpoints/${endpoint}/test`);
    expect(sent.status()).toBe(202);
    const event = (await sent.json()) as { id: string };

    const delivery = await receiver.waitFor((d) => d.eventId === event.id);
    expect(delivery.body.type).toBe('webhook.test');
    expect(delivery.verifiedWith).toEqual([body.secret]);
    expect(verifyHometownSignature(delivery.raw + ' ', delivery.signature, body.secret)).toBe(false);
});

test('sandbox:async finishes priced and sends estimate.completed within 5 seconds', async ({ request }) => {
    const accepted = await call(request, 'post', 'estimates', { input: { text: 'sandbox:async' } });
    expect(accepted.status()).toBe(202);
    const estimate = (await accepted.json()) as { id: string; status: string };
    expect(estimate.status).toBe('processing');

    const delivery = await receiver.waitFor(
        (d) => d.body.type === 'estimate.completed' && d.body.data.object['id'] === estimate.id,
        5_000,
    );
    expect(delivery.verifiedWith.length).toBe(1);
    expect(delivery.body.data.object['status']).toBe('priced');
    const read = await call(request, 'get', `estimates/${estimate.id}`);
    expect(((await read.json()) as { status: string }).status).toBe('priced');
});

test('sandbox:failed finishes failed and sends estimate.failed', async ({ request }) => {
    const estimate = (await (
        await call(request, 'post', 'estimates', { input: { text: 'sandbox:failed' } })
    ).json()) as { id: string };

    const delivery = await receiver.waitFor(
        (d) => d.body.type === 'estimate.failed' && d.body.data.object['id'] === estimate.id,
        5_000,
    );
    expect(delivery.body.data.object['error']).toMatchObject({ code: 'model_unavailable' });
});

test('after a rotation each delivery is signed with both secrets', async ({ request }) => {
    const rotated = (await (await call(request, 'post', `webhook_endpoints/${endpoint}/rotate_secret`)).json()) as {
        secret: string;
    };
    receiver.trust(rotated.secret);

    const event = (await (await call(request, 'post', `webhook_endpoints/${endpoint}/test`)).json()) as { id: string };
    const delivery = await receiver.waitFor((d) => d.eventId === event.id);
    expect(delivery.signature.match(/v1=/g)?.length).toBe(2);
    expect(delivery.verifiedWith.length).toBe(2);
});

test('a redelivery sends the same body again', async ({ request }) => {
    const first = receiver.deliveries.find((d) => d.body.type === 'estimate.completed');
    expect(first).toBeDefined();
    const before = receiver.deliveries.length;

    const res = await call(request, 'post', `events/${first?.eventId ?? ''}/redeliver`);
    expect(res.status()).toBe(202);
    const again = await receiver.waitFor(
        (d) => receiver.deliveries.indexOf(d) >= before && d.eventId === first?.eventId,
    );
    expect(again.raw).toBe(first?.raw);

    const detail = (await (await call(request, 'get', `events/${first?.eventId ?? ''}`)).json()) as {
        deliveries: { endpoint: string; status_code: number }[];
    };
    expect(detail.deliveries.filter((d) => d.endpoint === endpoint).map((d) => d.status_code)).toEqual([200, 200]);
});
