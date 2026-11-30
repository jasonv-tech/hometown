// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

// The built package on the oldest Node it supports: npx node@20.19.0 scripts/smoke.mjs, after npm run build.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { Hometown, InsufficientCreditsError, verifyWebhook } from '../dist/index.js';

const json = (status, body) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
const answers = [
  json(200, { id: 'est_1', object: 'estimate', status: 'priced' }),
  json(402, {
    code: 'insufficient_credits',
    title: 'Insufficient credits',
    detail: 'Buy credits.',
    request_id: 'req_1',
  }),
];
const hometown = new Hometown({ apiKey: 'hw_test_smoke', fetch: async () => answers.shift() });

const estimate = await hometown.estimates.create(
  { input: { text: 'sandbox:priced' } },
  { signal: new AbortController().signal },
);
assert.equal(estimate.status, 'priced');
await assert.rejects(hometown.estimates.create({ input: { text: 'x' } }), InsufficientCreditsError);

const vector = JSON.parse(readFileSync(new URL('../test/fixtures/webhook-signature.json', import.meta.url), 'utf8'));
const event = await verifyWebhook(vector.payload, vector.header, vector.secret, { now: vector.timestamp });
assert.equal(event.type, 'estimate.completed');

process.stdout.write(`smoke: the built package works on Node ${process.versions.node}\n`);
