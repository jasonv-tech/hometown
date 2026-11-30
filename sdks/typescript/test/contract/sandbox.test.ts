// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

// Runs every sandbox: entry against a real API with a test key; the sandbox never calls the model, so
// it costs nothing. Set HOMETOWN_BASE_URL and HOMETOWN_API_KEY to run it.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { describe, it } from 'node:test';
import { HometownError, Hometown, NotFoundError, errorsByCode } from '../../src/index.ts';
import type { Estimate } from '../../src/index.ts';

interface SandboxCase {
  readonly entry: string;
  readonly status?: string;
  readonly finishes_as?: string;
  readonly error?: string;
  readonly http?: number;
  readonly retry_after?: number;
}

const { HOMETOWN_BASE_URL: baseUrl, HOMETOWN_API_KEY: apiKey } = process.env;
const skip = baseUrl === undefined || apiKey === undefined ? 'needs HOMETOWN_BASE_URL and HOMETOWN_API_KEY' : false;
const file = new URL('../fixtures/sandbox-cases.json', import.meta.url);
const { cases } = JSON.parse(readFileSync(file, 'utf8')) as { cases: SandboxCase[] };

async function finished(hometown: Hometown, estimate: Estimate): Promise<Estimate> {
  for (let i = 0; i < 60 && estimate.status === 'processing'; i++) {
    await new Promise((resolve) => setTimeout(resolve, 500));
    estimate = await hometown.estimates.retrieve(estimate.id);
  }
  return estimate;
}

async function expectError(hometown: Hometown, sandbox: SandboxCase): Promise<void> {
  const error = await hometown.estimates
    .create({ input: { text: `sandbox:${sandbox.entry}` } })
    .catch((e: unknown) => e);
  const ErrorClass = errorsByCode[sandbox.error ?? ''];
  assert.ok(ErrorClass !== undefined && error instanceof ErrorClass, `sandbox:${sandbox.entry} threw ${String(error)}`);
  assert.ok(error instanceof HometownError);
  assert.equal(error.status, sandbox.http);
  assert.match(error.requestId ?? '', /^req_/);
  assert.equal(error.retryAfter, sandbox.retry_after ?? null);
}

describe('the sandbox, through the SDK', { skip }, () => {
  const hometown = new Hometown({ apiKey: apiKey ?? '', baseUrl: baseUrl ?? '', maxRetries: 0 });

  for (const sandbox of cases) {
    it(`sandbox:${sandbox.entry}`, async () => {
      if (sandbox.error !== undefined) {
        await expectError(hometown, sandbox);
        return;
      }
      const estimate = await hometown.estimates.create({ input: { text: `sandbox:${sandbox.entry}` } });
      assert.equal(estimate.object, 'estimate');
      assert.equal(estimate.environment, 'test');
      assert.equal(estimate.status, sandbox.status);
      if (sandbox.finishes_as !== undefined) {
        assert.equal((await finished(hometown, estimate)).status, sandbox.finishes_as);
      }
    });
  }

  it('lists, reads and deletes what it created', async () => {
    const created = await hometown.estimates.create({ input: { text: 'sandbox:priced' } });
    const page = await hometown.estimates.list({ limit: 5 });
    assert.ok(page.data?.some((estimate) => estimate.id === created.id));
    assert.equal((await hometown.estimates.retrieve(created.id)).id, created.id);
    await hometown.estimates.delete(created.id);
    await assert.rejects(hometown.estimates.retrieve(created.id), NotFoundError);
  });
});
