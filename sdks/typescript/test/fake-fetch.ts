// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import { Hometown } from '../src/index.ts';
import type { ClientOptions } from '../src/index.ts';

interface SentRequest {
  readonly url: URL;
  readonly method: string;
  readonly headers: Headers;
  readonly body: unknown;
}

/** A fetch that answers from a queue and records what it was sent. */
export class FakeFetch {
  readonly sent: SentRequest[] = [];
  readonly #answers: (Response | Error)[] = [];

  answer(status: number, body?: unknown, headers: Record<string, string> = {}): this {
    const text = body === undefined ? null : typeof body === 'string' ? body : JSON.stringify(body);
    this.#answers.push(new Response(text, { status, headers: { 'Content-Type': 'application/json', ...headers } }));
    return this;
  }

  fail(error: Error): this {
    this.#answers.push(error);
    return this;
  }

  readonly fetch = (input: string | URL | Request, init?: RequestInit): Promise<Response> => {
    const body = typeof init?.body === 'string' ? (JSON.parse(init.body) as unknown) : undefined;
    this.sent.push({
      url: new URL(input instanceof Request ? input.url : input),
      method: init?.method ?? 'GET',
      headers: new Headers(init?.headers),
      body,
    });
    const next = this.#answers.shift();
    if (next === undefined) {
      return Promise.reject(new Error('FakeFetch has no answer queued.'));
    }
    return next instanceof Error ? Promise.reject(next) : Promise.resolve(next);
  };

  /** The request at the index, failing the test when there is none. */
  at(index: number): SentRequest {
    const request = this.sent[index];
    if (request === undefined) {
      throw new Error(`No request ${String(index)} was sent.`);
    }
    return request;
  }
}

export function client(fake: FakeFetch, options: Partial<ClientOptions> = {}): Hometown {
  return new Hometown({
    apiKey: 'hw_test_example',
    baseUrl: 'https://api.example.test/v1',
    fetch: fake.fetch,
    ...options,
  });
}

export function problem(code: string, status: number, extra: Record<string, unknown> = {}): Record<string, unknown> {
  return {
    type: `https://developers.wfskills.com/errors/${code}`,
    title: 'Title',
    status,
    detail: `Detail of ${code}.`,
    code,
    request_id: 'req_01JA0EXAMPLE',
    ...extra,
  };
}
