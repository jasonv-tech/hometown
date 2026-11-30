// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

export interface ClientOptions {
  /** Your secret key: `hw_test_…` for the sandbox and test data, `hw_live_…` for real estimates. */
  readonly apiKey: string;
  /** Defaults to https://api.wfskills.com/v1. Plain http is accepted only for localhost. */
  readonly baseUrl?: string;
  /** How many times a 429 or 503 that carries Retry-After is retried. Defaults to 2. */
  readonly maxRetries?: number;
  /** A Retry-After longer than this many seconds is not waited for; the error is thrown. Defaults to 60. */
  readonly maxRetryWait?: number;
  /** Milliseconds each attempt may take, answer included. Defaults to 120000; an estimate with photos can take a while. */
  readonly timeout?: number;
  /** A fetch to use instead of the global one. */
  readonly fetch?: typeof fetch;
}

export interface RequestOptions {
  /** Only estimates.create, estimates.followUp and customers.create send one. Left out, the client makes one per call and keeps it across retries. */
  readonly idempotencyKey?: string;
  /** Milliseconds each attempt of this request may take. */
  readonly timeout?: number;
  readonly signal?: AbortSignal;
}

const LOOPBACK = new Set(['localhost', '127.0.0.1', '[::1]']);

/** @internal The options with their defaults, or a TypeError that says which one is wrong. */
export function checkOptions(options: ClientOptions): Required<Omit<ClientOptions, 'fetch'>> & { fetch: typeof fetch } {
  const resolved = {
    apiKey: checkKey(options.apiKey),
    baseUrl: checkBaseUrl(options.baseUrl ?? 'https://api.wfskills.com/v1'),
    maxRetries: options.maxRetries ?? 2,
    maxRetryWait: options.maxRetryWait ?? 60,
    timeout: options.timeout ?? 120_000,
    fetch: options.fetch ?? globalThis.fetch.bind(globalThis),
  };
  const counts = [resolved.maxRetries, resolved.maxRetryWait];
  if (!counts.every((n) => Number.isInteger(n) && n >= 0)) {
    throw new TypeError('maxRetries and maxRetryWait must be whole numbers of 0 or more.');
  }
  checkTimeout(resolved.timeout);
  return resolved;
}

function checkKey(apiKey: string): string {
  if (!/^[\x21-\x7e]+$/.test(apiKey)) {
    throw new TypeError(
      'apiKey is empty or has spaces. Pass the secret key from the dashboard, hw_test_… or hw_live_….',
    );
  }
  return apiKey;
}

function checkBaseUrl(given: string): string {
  const baseUrl = given.replace(/\/+$/, '');
  const url = URL.canParse(baseUrl) ? new URL(baseUrl) : null;
  const secure = url?.protocol === 'https:' || (url?.protocol === 'http:' && LOOPBACK.has(url.hostname));
  if (!secure) {
    throw new TypeError(`baseUrl must be an https URL (http only for localhost), not ${baseUrl}.`);
  }
  return baseUrl;
}

/** @internal A path value as the URL takes it; "." and ".." would point the request at another endpoint. */
export function checkPathValue(name: string, value: string | undefined): string {
  if (value === undefined || value === '' || value === '.' || value === '..') {
    throw new TypeError(`${name} is required and cannot be "", "." or "..".`);
  }
  return value;
}

/** @internal An Idempotency-Key the API accepts: 1 to 64 printable characters, with no space at either end. */
export function checkIdempotencyKey(key: string | undefined): string | undefined {
  if (key !== undefined && !/^[\x21-\x7e](?:[\x20-\x7e]{0,62}[\x21-\x7e])?$/.test(key)) {
    throw new TypeError('idempotencyKey must be 1 to 64 printable characters, with no space at either end.');
  }
  return key;
}

/** @internal Milliseconds for an attempt: a positive whole number, which AbortSignal.timeout takes. */
export function checkTimeout(timeout: number): number {
  if (!Number.isInteger(timeout) || timeout <= 0) {
    throw new TypeError('timeout must be a whole number of milliseconds, more than 0.');
  }
  return timeout;
}
