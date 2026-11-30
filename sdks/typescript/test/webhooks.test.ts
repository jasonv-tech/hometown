// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import assert from 'node:assert/strict';
import { createHmac } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { describe, it } from 'node:test';
import { WebhookSignatureError, verifyWebhook } from '../src/index.ts';

/** A delivery the API signed, with both secrets of a rotation. */
const vector = JSON.parse(readFileSync(new URL('fixtures/webhook-signature.json', import.meta.url), 'utf8')) as {
  payload: string;
  timestamp: number;
  secret: string;
  previous_secret: string;
  header: string;
};
const now = vector.timestamp + 10;

describe('verifyWebhook', () => {
  it('returns the event when the current secret signed it', async () => {
    const event = await verifyWebhook(vector.payload, vector.header, vector.secret, { now });
    assert.equal(event.id, 'evt_01JA0F3W9K2M7X5N8Q4R6T1V0Z');
    assert.equal(event.type, 'estimate.completed');
  });

  it('accepts the previous secret during a rotation, and raw bytes', async () => {
    const bytes = new TextEncoder().encode(vector.payload);
    const event = await verifyWebhook(bytes, vector.header, vector.previous_secret, { now });
    assert.equal(event.object, 'event');
  });

  const rejected: [string, () => Promise<unknown>][] = [
    ['an altered body', () => verifyWebhook(`${vector.payload} `, vector.header, vector.secret, { now })],
    ['another secret', () => verifyWebhook(vector.payload, vector.header, `hwsec_${'0'.repeat(48)}`, { now })],
    [
      'a delivery past the tolerance',
      () => verifyWebhook(vector.payload, vector.header, vector.secret, { now: now + 300 }),
    ],
    ['a missing header', () => verifyWebhook(vector.payload, null, vector.secret, { now })],
    [
      'a header without v1',
      () => verifyWebhook(vector.payload, `t=${String(vector.timestamp)}`, vector.secret, { now }),
    ],
  ];
  for (const [what, attempt] of rejected) {
    it(`rejects ${what}`, async () => {
      await assert.rejects(attempt(), WebhookSignatureError);
    });
  }

  it('honors a tolerance of its own, both ways in time', async () => {
    await assert.rejects(
      verifyWebhook(vector.payload, vector.header, vector.secret, { now: now + 60, tolerance: 30 }),
      WebhookSignatureError,
    );
    await assert.rejects(
      verifyWebhook(vector.payload, vector.header, vector.secret, { now: vector.timestamp - 400 }),
      WebhookSignatureError,
    );
    const event = await verifyWebhook(vector.payload, vector.header, vector.secret, { now: now + 500, tolerance: 600 });
    assert.equal(event.object, 'event');
  });

  it('refuses a malformed timestamp and an empty secret', async () => {
    const v1 = vector.header.split(',')[1] ?? '';
    await assert.rejects(verifyWebhook(vector.payload, `t=12x,${v1}`, vector.secret, { now }), WebhookSignatureError);
    await assert.rejects(verifyWebhook(vector.payload, vector.header, '', { now }), TypeError);
  });

  it('refuses a signed body that is not JSON', async () => {
    const signature = createHmac('sha256', vector.secret)
      .update(`${String(vector.timestamp)}.not json`)
      .digest('hex');
    const header = `t=${String(vector.timestamp)},v1=${signature}`;
    await assert.rejects(verifyWebhook('not json', header, vector.secret, { now }), WebhookSignatureError);
  });

  it('refuses a signed body that is not an event', async () => {
    const signature = createHmac('sha256', vector.secret)
      .update(`${String(vector.timestamp)}.[1]`)
      .digest('hex');
    const header = `t=${String(vector.timestamp)},v1=${signature}`;
    await assert.rejects(verifyWebhook('[1]', header, vector.secret, { now }), WebhookSignatureError);
  });
});
