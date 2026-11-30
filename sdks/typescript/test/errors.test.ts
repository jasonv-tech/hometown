// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { describe, it } from 'node:test';
import { HometownError, errorsByCode } from '../src/index.ts';
import { FakeFetch, client, problem } from './fake-fetch.ts';

interface CatalogEntry {
  readonly code: string;
  readonly status: number;
}

/** The catalog of the contract this SDK was generated from. */
function catalog(): readonly CatalogEntry[] {
  const file = new URL('fixtures/error-catalog.json', import.meta.url);
  return (JSON.parse(readFileSync(file, 'utf8')) as { errors: CatalogEntry[] }).errors;
}

async function errorFor(status: number, body: unknown, headers: Record<string, string> = {}): Promise<HometownError> {
  const fake = new FakeFetch().answer(status, body, headers);
  const error = await client(fake, { maxRetries: 0 })
    .balance.retrieve()
    .catch((e: unknown) => e);
  assert.ok(error instanceof HometownError);
  return error;
}

describe('each code of the catalog', () => {
  for (const { code, status } of catalog()) {
    it(`${code} throws its own class with the request id`, async () => {
      const error = await errorFor(status, problem(code, status, { param: 'input.text' }));
      const ErrorClass = errorsByCode[code];
      assert.ok(ErrorClass !== undefined, `${code} has no class`);
      assert.ok(error instanceof ErrorClass);
      assert.equal(error.name, ErrorClass.name);
      assert.equal(error.code, code);
      assert.equal(error.status, status);
      assert.equal(error.requestId, 'req_01JA0EXAMPLE');
      assert.equal(error.param, 'input.text');
      assert.equal(error.message, `Title: Detail of ${code}.`);
    });
  }

  it('has no class the catalog lacks', () => {
    assert.deepEqual(
      Object.keys(errorsByCode).sort(),
      catalog()
        .map((entry) => entry.code)
        .sort(),
    );
  });
});

describe('an answer the catalog does not cover', () => {
  it('keeps an unknown code on a plain HometownError', async () => {
    const error = await errorFor(418, problem('brand_new_code', 418));
    assert.equal(error.constructor, HometownError);
    assert.equal(error.code, 'brand_new_code');
  });

  it('takes the request id from the header when the body is not a problem', async () => {
    const error = await errorFor(502, '<html>Bad gateway</html>', { 'X-Request-Id': 'req_from_header' });
    assert.equal(error.code, null);
    assert.equal(error.title, 'HTTP 502');
    assert.equal(error.requestId, 'req_from_header');
  });

  it('lists the fields of validation_failed', async () => {
    const errors = [{ param: 'input.text', code: 'required', detail: 'Send input.text.' }];
    const error = await errorFor(422, problem('validation_failed', 422, { errors }));
    assert.deepEqual(error.errors, errors);
  });
});
