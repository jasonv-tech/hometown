// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { API_VERSION, ConnectionError, Hometown, RateLimitedError, SDK_VERSION } from '../src/index.ts';
import { FakeFetch, client, problem } from './fake-fetch.ts';

const priced = {
  id: 'est_1',
  object: 'estimate',
  status: 'priced',
  environment: 'test',
  created_at: '2026-10-10T00:00:00Z',
};

describe('every request', () => {
  it('carries the key, the pinned version, the client and JSON headers', async () => {
    const fake = new FakeFetch().answer(200, priced);
    await client(fake).estimates.retrieve('est_1');

    const { headers, url, method } = fake.at(0);
    assert.equal(method, 'GET');
    assert.equal(url.href, 'https://api.example.test/v1/estimates/est_1');
    assert.equal(headers.get('Authorization'), 'Bearer hw_test_example');
    assert.equal(headers.get('Hometown-Version'), API_VERSION);
    assert.equal(headers.get('User-Agent'), `hometown-estimator-typescript/${SDK_VERSION}`);
    assert.equal(headers.get('Accept'), 'application/json');
    assert.equal(headers.get('Content-Type'), null);
    assert.equal(headers.get('Idempotency-Key'), null);
  });

  it('encodes path parameters and leaves out query parameters that are not set', async () => {
    const fake = new FakeFetch().answer(200, { object: 'list', data: [], has_more: false });
    await client(fake).records.list('jobs/../x', { limit: 5, starting_after: undefined });

    assert.equal(fake.at(0).url.pathname, '/v1/records/jobs%2F..%2Fx');
    assert.equal(fake.at(0).url.search, '?limit=5');
  });

  it('resolves with nothing on 204', async () => {
    const fake = new FakeFetch().answer(204);
    await assert.doesNotReject(client(fake).estimates.delete('est_1'));
    assert.equal(fake.at(0).method, 'DELETE');
  });

  it('refuses an empty key before sending anything', () => {
    assert.throws(() => new Hometown({ apiKey: '' }), TypeError);
  });
});

describe('Idempotency-Key', () => {
  it('is a fresh UUID on each create, sent with the JSON body', async () => {
    const fake = new FakeFetch().answer(200, priced).answer(200, priced);
    const hometown = client(fake);
    await hometown.estimates.create({ input: { text: 'Paint a bedroom' } });
    await hometown.estimates.create({ input: { text: 'Paint a bedroom' } });

    const [first, second] = [fake.at(0).headers.get('Idempotency-Key'), fake.at(1).headers.get('Idempotency-Key')];
    assert.match(first ?? '', /^[0-9a-f-]{36}$/);
    assert.notEqual(first, second);
    assert.equal(fake.at(0).headers.get('Content-Type'), 'application/json');
    assert.deepEqual(fake.at(0).body, { input: { text: 'Paint a bedroom' } });
  });

  it('is the one you pass, on create, follow-up and new customers', async () => {
    const fake = new FakeFetch().answer(200, priced).answer(200, priced).answer(201, { id: 'cus_1' });
    const hometown = client(fake);
    await hometown.estimates.create({ input: { text: 'x' } }, { idempotencyKey: 'order-1' });
    await hometown.estimates.followUp(
      'est_1',
      { input: { messages: [{ role: 'customer', content: 'About 100 feet' }] } },
      { idempotencyKey: 'order-2' },
    );
    await hometown.customers.create({ external_id: 'crm-1' }, { idempotencyKey: 'order-3' });

    assert.deepEqual(
      fake.sent.map((request) => request.headers.get('Idempotency-Key')),
      ['order-1', 'order-2', 'order-3'],
    );
  });
});

describe('retries', () => {
  it('waits Retry-After on 429 and 503 and keeps the Idempotency-Key', async () => {
    const fake = new FakeFetch()
      .answer(429, problem('rate_limited', 429), { 'Retry-After': '0' })
      .answer(503, problem('model_unavailable', 503), { 'Retry-After': '0' })
      .answer(200, priced);
    const estimate = await client(fake).estimates.create({ input: { text: 'x' } });

    assert.equal(estimate.status, 'priced');
    assert.equal(fake.sent.length, 3);
    assert.equal(new Set(fake.sent.map((request) => request.headers.get('Idempotency-Key'))).size, 1);
  });

  it('stops after maxRetries and throws the last error', async () => {
    const fake = new FakeFetch()
      .answer(429, problem('rate_limited', 429), { 'Retry-After': '0' })
      .answer(429, problem('rate_limited', 429), { 'Retry-After': '0' });
    await assert.rejects(client(fake, { maxRetries: 1 }).tasks.list(), RateLimitedError);
    assert.equal(fake.sent.length, 2);
  });

  it('does not retry without Retry-After, past maxRetryWait, or on other statuses', async () => {
    const fake = new FakeFetch()
      .answer(503, problem('service_unavailable', 503))
      .answer(429, problem('daily_quota_reached', 429), { 'Retry-After': '3600' })
      .answer(500, problem('internal_error', 500), { 'Retry-After': '0' });
    const hometown = client(fake);
    for (let i = 0; i < 3; i++) {
      await assert.rejects(hometown.balance.retrieve());
    }
    assert.equal(fake.sent.length, 3);
  });

  it('reads Retry-After given as an HTTP date', async () => {
    const fake = new FakeFetch()
      .answer(429, problem('rate_limited', 429), { 'Retry-After': new Date(Date.now() - 1000).toUTCString() })
      .answer(200, { object: 'balance' });
    await client(fake).balance.retrieve();
    assert.equal(fake.sent.length, 2);
  });
});

describe('connection failures', () => {
  it('wrap the cause in a ConnectionError', async () => {
    const cause = new TypeError('fetch failed');
    const fake = new FakeFetch().fail(cause);
    const error = await client(fake)
      .account.retrieve()
      .catch((e: unknown) => e);
    assert.ok(error instanceof ConnectionError);
    assert.equal(error.cause, cause);
    assert.match(error.message, /failed/);
  });

  it('say when the caller aborted', async () => {
    const controller = new AbortController();
    controller.abort();
    const fake = new FakeFetch().fail(new DOMException('aborted', 'AbortError'));
    await assert.rejects(client(fake).account.retrieve({ signal: controller.signal }), /was aborted/);
  });
});
