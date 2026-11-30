// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import type { FieldError } from './generated/models.ts';

/** What the transport knows about a failed answer when it builds the error. */
export interface ErrorInit {
  readonly status: number;
  readonly code: string | null;
  readonly title: string;
  readonly detail: string;
  readonly type: string | null;
  readonly param: string | null;
  readonly errors: readonly FieldError[];
  readonly requestId: string | null;
  readonly retryAfter: number | null;
}

/**
 * The API answered with an error. Every code of the catalog has its own subclass, such as
 * InsufficientCreditsError; a code this version does not know arrives as a plain HometownError
 * with the code set, so check `status` for those.
 */
export class HometownError extends Error {
  /** HTTP status of the answer. */
  readonly status: number;
  /** The catalog code, such as `insufficient_credits`. Null when the body was not a problem document. */
  readonly code: string | null;
  readonly title: string;
  readonly detail: string;
  /** Link to the page that explains the code. */
  readonly type: string | null;
  /** The request field at fault, when there is one. */
  readonly param: string | null;
  /** One entry per field on `validation_failed`; empty otherwise. */
  readonly errors: readonly FieldError[];
  /** Quote it when you write to support. */
  readonly requestId: string | null;
  /** Seconds the API asked you to wait, from Retry-After. */
  readonly retryAfter: number | null;

  constructor(init: ErrorInit, options?: ErrorOptions) {
    super(init.detail === '' ? init.title : `${init.title}: ${init.detail}`, options);
    this.name = 'HometownError';
    this.status = init.status;
    this.code = init.code;
    this.title = init.title;
    this.detail = init.detail;
    this.type = init.type;
    this.param = init.param;
    this.errors = init.errors;
    this.requestId = init.requestId;
    this.retryAfter = init.retryAfter;
  }
}

/** The request never got an answer: the network failed, or the timeout or your signal stopped it. */
export class ConnectionError extends Error {
  constructor(message: string, options?: ErrorOptions) {
    super(message, options);
    this.name = 'ConnectionError';
  }
}

/** A webhook delivery failed the Hometown-Signature check. Answer it with a 400 and do not act on it. */
export class WebhookSignatureError extends Error {
  constructor(message: string) {
    super(message);
    this.name = 'WebhookSignatureError';
  }
}
