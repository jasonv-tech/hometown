// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { Hometown } from '../src/index.ts';
import type { ClientOptions } from '../src/index.ts';
import { FakeFetch, client } from './fake-fetch.ts';

describe('options are checked before anything is sent', () => {
  const wrong: [string, Partial<ClientOptions>][] = [
    ['an empty key', { apiKey: '' }],
    ['a key with a line break', { apiKey: 'hw_test_x\r\nX-Injected: 1' }],
    ['plain http to another host', { baseUrl: 'http://api.example.test/v1' }],
    ['a base URL that is not a URL', { baseUrl: 'not a url' }],
    ['a negative retry count', { maxRetries: -1 }],
    ['a fractional retry wait', { maxRetryWait: 1.5 }],
    ['a zero timeout', { timeout: 0 }],
  ];
  for (const [what, options] of wrong) {
    it(`refuses ${what}`, () => {
      assert.throws(() => new Hometown({ apiKey: 'hw_test_example', ...options }), TypeError);
    });
  }

  it('accepts plain http on localhost, for a local API', () => {
    assert.doesNotThrow(() => new Hometown({ apiKey: 'hw_test_example', baseUrl: 'http://127.0.0.1:8080/v1' }));
  });

  it('drops a trailing slash from the base URL', async () => {
    const fake = new FakeFetch().answer(200, {});
    await client(fake, { baseUrl: 'https://api.example.test/v1/' }).balance.retrieve();
    assert.equal(fake.at(0).url.href, 'https://api.example.test/v1/balance');
  });
});

describe('values that would change the request are refused', () => {
  for (const id of ['', '.', '..']) {
    it(`an id of "${id}"`, async () => {
      const fake = new FakeFetch();
      await assert.rejects(client(fake).customers.listEstimates(id), TypeError);
      assert.equal(fake.sent.length, 0);
    });
  }

  for (const key of ['', ' order-1', 'x'.repeat(65), 'order-1\r\nX-Injected: yes']) {
    it(`an Idempotency-Key of ${String(key.length)} characters`, async () => {
      const fake = new FakeFetch();
      await assert.rejects(client(fake).estimates.create({ input: { text: 'x' } }, { idempotencyKey: key }), TypeError);
      assert.equal(fake.sent.length, 0);
    });
  }

  for (const timeout of [0, -1, 1.5, Number.NaN]) {
    it(`a per-request timeout of ${String(timeout)}`, async () => {
      const fake = new FakeFetch();
      await assert.rejects(client(fake).balance.retrieve({ timeout }), TypeError);
      assert.equal(fake.sent.length, 0);
    });
  }

  it('a query value of null is left out', async () => {
    const fake = new FakeFetch().answer(200, {});
    await client(fake).estimates.list({ limit: 3, status: null as unknown as undefined });
    assert.equal(fake.at(0).url.search, '?limit=3');
  });
});
