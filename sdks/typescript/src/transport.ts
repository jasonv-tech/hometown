// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import { ConnectionError, HometownError } from './errors.ts';
import type { FieldError } from './generated/models.ts';
import { errorsByCode } from './generated/errors.ts';
import { checkIdempotencyKey, checkOptions, checkPathValue, checkTimeout } from './options.ts';
import type { ClientOptions, RequestOptions } from './options.ts';
import { API_VERSION, SDK_VERSION } from './version.ts';

/** @internal How a generated resource method describes its call. */
export interface Operation {
  readonly method: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  readonly path: string;
  readonly pathParams?: Readonly<Record<string, string>>;
  readonly query?: object;
  readonly body?: unknown;
  readonly idempotent: boolean;
}

/** One answer, read in full while the timeout still applies. */
interface Exchange {
  readonly status: number;
  readonly headers: Headers;
  readonly text: string;
}

const RETRIED_STATUSES = new Set([429, 503]);

/** @internal Sends one operation, with the headers, retries and errors every call shares. */
export class Transport {
  readonly #options: Required<Omit<ClientOptions, 'fetch'>> & { fetch: typeof fetch };

  constructor(options: ClientOptions) {
    this.#options = checkOptions(options);
  }

  async request<T>(operation: Operation, options: RequestOptions): Promise<T> {
    const url = this.#url(operation);
    const headers = this.#headers(operation, options);
    const body = operation.body === undefined ? null : JSON.stringify(operation.body);

    for (let attempt = 0; ; attempt++) {
      const exchange = await this.#send(url, { method: operation.method, headers, body }, options);
      if (exchange.status >= 200 && exchange.status < 300) {
        return (exchange.status === 204 ? undefined : parseAnswer(exchange)) as T;
      }
      const error = toError(exchange);
      const wait = error.retryAfter;
      const retry = RETRIED_STATUSES.has(error.status) && attempt < this.#options.maxRetries;
      if (!retry || wait === null || wait > this.#options.maxRetryWait) {
        throw error;
      }
      await sleep(wait * 1000, options.signal);
    }
  }

  #url(operation: Operation): string {
    const path = operation.path.replace(/\{\w+\}/g, (placeholder) => {
      const name = placeholder.slice(1, -1);
      return encodeURIComponent(checkPathValue(name, operation.pathParams?.[name]));
    });
    const query = new URLSearchParams();
    for (const [name, value] of Object.entries(operation.query ?? {})) {
      if (value !== undefined && value !== null) {
        query.append(name, String(value));
      }
    }
    const search = query.toString();
    return `${this.#options.baseUrl}${path}${search === '' ? '' : `?${search}`}`;
  }

  #headers(operation: Operation, options: RequestOptions): Headers {
    const headers = new Headers({
      Authorization: `Bearer ${this.#options.apiKey}`,
      Accept: 'application/json',
      'Hometown-Version': API_VERSION,
      'User-Agent': `hometown-estimator-typescript/${SDK_VERSION}`,
    });
    if (operation.body !== undefined) {
      headers.set('Content-Type', 'application/json');
    }
    if (operation.idempotent) {
      headers.set('Idempotency-Key', checkIdempotencyKey(options.idempotencyKey) ?? crypto.randomUUID());
    }
    return headers;
  }

  /** One attempt: the timeout covers the answer's body too, so a cut-off answer is a ConnectionError. */
  async #send(url: string, init: RequestInit, options: RequestOptions): Promise<Exchange> {
    const timeout = AbortSignal.timeout(checkTimeout(options.timeout ?? this.#options.timeout));
    const signal = options.signal === undefined ? timeout : AbortSignal.any([options.signal, timeout]);
    try {
      const response = await this.#options.fetch(url, { ...init, signal });
      return { status: response.status, headers: response.headers, text: await response.text() };
    } catch (cause) {
      const reason = timeout.aborted ? 'timed out' : signal.aborted ? 'was aborted' : 'failed';
      throw new ConnectionError(`The request to ${url} ${reason}.`, { cause });
    }
  }
}

function parseAnswer(exchange: Exchange): unknown {
  try {
    const answer: unknown = JSON.parse(exchange.text);
    if (typeof answer !== 'object' || answer === null || Array.isArray(answer)) {
      throw new SyntaxError('not a JSON object');
    }
    return answer;
  } catch (cause) {
    const detail = `The API answered HTTP ${String(exchange.status)} with a body that is not a JSON object.`;
    throw new HometownError({ ...emptyProblem(exchange), title: 'Unreadable answer', detail }, { cause });
  }
}

function toError(exchange: Exchange): HometownError {
  const problem = readProblem(exchange.text);
  const code = stringOrNull(problem.code);
  const ErrorClass = code === null ? HometownError : (errorsByCode[code] ?? HometownError);
  const fallback = emptyProblem(exchange);
  return new ErrorClass({
    ...fallback,
    code,
    title: stringOrNull(problem.title) ?? fallback.title,
    detail: stringOrNull(problem.detail) ?? '',
    type: stringOrNull(problem.type),
    param: stringOrNull(problem.param),
    errors: Array.isArray(problem.errors) ? problem.errors.filter(isFieldError) : [],
    requestId: stringOrNull(problem.request_id) ?? fallback.requestId,
  });
}

function emptyProblem(exchange: Exchange): ConstructorParameters<typeof HometownError>[0] {
  return {
    status: exchange.status,
    code: null,
    title: `HTTP ${String(exchange.status)}`,
    detail: '',
    type: null,
    param: null,
    errors: [],
    requestId: exchange.headers.get('X-Request-Id'),
    retryAfter: retryAfter(exchange.headers.get('Retry-After')),
  };
}

/** The fields of an RFC 9457 problem document, unchecked. */
type ProblemFields = Partial<Record<'type' | 'title' | 'detail' | 'code' | 'param' | 'errors' | 'request_id', unknown>>;

function readProblem(text: string): ProblemFields {
  try {
    const body: unknown = JSON.parse(text);
    return typeof body === 'object' && body !== null && !Array.isArray(body) ? body : {};
  } catch {
    return {};
  }
}

function stringOrNull(value: unknown): string | null {
  return typeof value === 'string' ? value : null;
}

function isFieldError(value: unknown): value is FieldError {
  if (typeof value !== 'object' || value === null || Array.isArray(value)) {
    return false;
  }
  const entry = value as Record<string, unknown>;
  return ['param', 'code', 'detail'].every((field) => entry[field] === undefined || typeof entry[field] === 'string');
}

/** Seconds from a Retry-After of either form: whole seconds, or an HTTP date such as "Wed, 21 Oct 2026 07:28:00 GMT". */
function retryAfter(header: string | null): number | null {
  const value = header?.trim() ?? '';
  if (/^[0-9]+$/.test(value)) {
    return Number(value);
  }
  if (!/^[A-Za-z]{3}, /.test(value)) {
    return null;
  }
  const at = Date.parse(value);
  return Number.isNaN(at) ? null : Math.max(0, Math.ceil((at - Date.now()) / 1000));
}

function sleep(ms: number, signal: AbortSignal | undefined): Promise<void> {
  return new Promise((resolve, reject) => {
    const abort = (): void => {
      clearTimeout(timer);
      reject(new ConnectionError('The request was aborted.', { cause: signal?.reason }));
    };
    const timer = setTimeout(() => {
      signal?.removeEventListener('abort', abort);
      resolve();
    }, ms);
    if (signal?.aborted === true) {
      abort();
      return;
    }
    signal?.addEventListener('abort', abort, { once: true });
  });
}
