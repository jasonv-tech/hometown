// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { ConnectionError, HometownError } from '../src/index.ts';
import { FakeFetch, client, problem } from './fake-fetch.ts';

/** A fetch that never answers, ending only when its signal aborts. */
function hanging(): typeof fetch {
  return (...[, init]: Parameters<typeof fetch>) =>
    new Promise<Response>((...[, reject]: [unknown, (reason: unknown) => void]) => {
      init?.signal?.addEventListener('abort', () => {
        reject(init.signal?.reason);
      });
    });
}

describe('an answer that cannot be read', () => {
  it('an empty 200 is unreadable: only 204 answers nothing', async () => {
    const error = await client(new FakeFetch().answer(200, ''))
      .balance.retrieve()
      .catch((e: unknown) => e);
    assert.ok(error instanceof HometownError);
    assert.equal(error.title, 'Unreadable answer');
  });

  it('a 2xx body that is not JSON is a HometownError with the request id', async () => {
    const fake = new FakeFetch().answer(200, '<html>maintenance</html>', { 'X-Request-Id': 'req_proxy' });
    const error = await client(fake)
      .balance.retrieve()
      .catch((e: unknown) => e);
    assert.ok(error instanceof HometownError);
    assert.equal(error.title, 'Unreadable answer');
    assert.equal(error.requestId, 'req_proxy');
  });

  it('a Retry-After that is neither seconds nor a date is not waited for', async () => {
    const fake = new FakeFetch().answer(429, problem('rate_limited', 429), { 'Retry-After': '1.5' });
    const error = await client(fake)
      .balance.retrieve()
      .catch((e: unknown) => e);
    assert.ok(error instanceof HometownError);
    assert.equal(error.retryAfter, null);
    assert.equal(fake.sent.length, 1);
  });
});

/** A fetch whose answer sends its headers, then a body that stalls until the signal aborts, as fetch does. */
function stalling(): typeof fetch {
  return (...[, init]: Parameters<typeof fetch>) => {
    const body = new ReadableStream({
      start: (controller) => {
        init?.signal?.addEventListener('abort', () => {
          controller.error(init.signal?.reason);
        });
      },
    });
    return Promise.resolve(new Response(body, { status: 200 }));
  };
}

describe('time limits', () => {
  it('an answer cut off after its headers is a ConnectionError that says it timed out', async () => {
    const error = await client(new FakeFetch(), { fetch: stalling(), timeout: 20 })
      .balance.retrieve()
      .catch((e: unknown) => e);
    assert.ok(error instanceof ConnectionError);
    assert.match(error.message, /timed out/);
  });

  it('a request past its timeout is a ConnectionError that says it timed out', async () => {
    const error = await client(new FakeFetch(), { fetch: hanging(), timeout: 20 })
      .balance.retrieve()
      .catch((e: unknown) => e);
    assert.ok(error instanceof ConnectionError);
    assert.match(error.message, /timed out/);
  });

  it('a per-request timeout wins over the client one', async () => {
    const started = Date.now();
    await assert.rejects(
      client(new FakeFetch(), { fetch: hanging() }).balance.retrieve({ timeout: 20 }),
      ConnectionError,
    );
    assert.ok(Date.now() - started < 5_000);
  });

  it('aborting during a Retry-After wait stops at once', async () => {
    const controller = new AbortController();
    const fake = new FakeFetch().answer(429, problem('rate_limited', 429), { 'Retry-After': '30' });
    const pending = client(fake).balance.retrieve({ signal: controller.signal });
    setTimeout(() => {
      controller.abort();
    }, 20);
    await assert.rejects(pending, /was aborted/);
    assert.equal(fake.sent.length, 1);
  });
});
