// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import { WebhookSignatureError } from './errors.ts';
import type { Event } from './generated/models.ts';

export interface VerifyOptions {
  /** Seconds a delivery stays valid after its timestamp. Defaults to 300. */
  readonly tolerance?: number;
  /** The current time in Unix seconds. Leave it out outside tests. */
  readonly now?: number;
}

/**
 * Checks the Hometown-Signature header of a webhook delivery and returns the event.
 * Pass the body exactly as it arrived, before any JSON parsing, and the endpoint's secret.
 * Throws WebhookSignatureError when no signature matches or the timestamp is outside the tolerance.
 */
export async function verifyWebhook(
  payload: string | Uint8Array,
  header: string | null | undefined,
  secret: string,
  options: VerifyOptions = {},
): Promise<Event> {
  if (secret === '') {
    throw new TypeError('secret is empty. Pass the endpoint secret from the dashboard, hwsec_….');
  }
  const body = typeof payload === 'string' ? new TextEncoder().encode(payload) : payload;
  const { timestamp, signatures } = parseHeader(header ?? '');
  checkTimestamp(timestamp, options);

  const expected = await sign(secret, timestamp, body);
  if (!signatures.some((signature) => constantTimeEqual(signature, expected))) {
    throw new WebhookSignatureError('No signature matches. Check the secret and that the body was not changed.');
  }
  return parseEvent(body);
}

function checkTimestamp(timestamp: number, options: VerifyOptions): void {
  const now = options.now ?? Math.floor(Date.now() / 1000);
  if (Math.abs(now - timestamp) > (options.tolerance ?? 300)) {
    throw new WebhookSignatureError(
      "The delivery's timestamp is outside the tolerance. Check that your clock is right.",
    );
  }
}

function parseEvent(body: Uint8Array): Event {
  let event: unknown;
  try {
    event = JSON.parse(new TextDecoder().decode(body));
  } catch {
    throw new WebhookSignatureError('The signed body is not JSON.');
  }
  if (typeof event !== 'object' || event === null || Array.isArray(event)) {
    throw new WebhookSignatureError('The signed body is not an event.');
  }
  return event as Event;
}

function parseHeader(header: string): { timestamp: number; signatures: string[] } {
  let timestamp: number | null = null;
  const signatures: string[] = [];
  for (const part of header.split(',')) {
    const [name, value = ''] = part.trim().split(/=(.*)/s);
    if (name === 't' && /^\d+$/.test(value)) {
      timestamp = Number(value);
    } else if (name === 'v1' && value !== '') {
      signatures.push(value);
    }
  }
  if (timestamp === null || signatures.length === 0) {
    throw new WebhookSignatureError('The Hometown-Signature header is missing or malformed.');
  }
  return { timestamp, signatures };
}

async function sign(secret: string, timestamp: number, body: Uint8Array): Promise<string> {
  const encoder = new TextEncoder();
  const key = await crypto.subtle.importKey('raw', encoder.encode(secret), { name: 'HMAC', hash: 'SHA-256' }, false, [
    'sign',
  ]);
  const prefix = encoder.encode(`${String(timestamp)}.`);
  const message = new Uint8Array(prefix.length + body.length);
  message.set(prefix);
  message.set(body, prefix.length);
  const digest = new Uint8Array(await crypto.subtle.sign('HMAC', key, message));
  return Array.from(digest, (byte) => byte.toString(16).padStart(2, '0')).join('');
}

function constantTimeEqual(a: string, b: string): boolean {
  if (a.length !== b.length) {
    return false;
  }
  let difference = 0;
  for (let i = 0; i < a.length; i++) {
    difference |= a.charCodeAt(i) ^ b.charCodeAt(i);
  }
  return difference === 0;
}
