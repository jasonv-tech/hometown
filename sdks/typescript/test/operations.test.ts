// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { describe, it } from 'node:test';
import { FakeFetch, client } from './fake-fetch.ts';

interface ContractOperation {
  readonly resource: string;
  readonly method: string;
  readonly http: string;
  readonly path: string;
  readonly path_params: readonly string[];
  readonly body: 'none' | 'optional' | 'required';
  readonly idempotent: boolean;
  readonly answers: 'nothing' | 'object';
}

type Method = (...args: unknown[]) => Promise<unknown>;

const { operations } = JSON.parse(readFileSync(new URL('fixtures/operations.json', import.meta.url), 'utf8')) as {
  operations: ContractOperation[];
};

/** The method a resource exposes, or a failed assertion naming what is missing. */
function methodOf(fake: FakeFetch, operation: ContractOperation): Method {
  const resource = (client(fake) as unknown as Record<string, Record<string, unknown> | undefined>)[operation.resource];
  const method = resource?.[operation.method];
  assert.equal(typeof method, 'function', `${operation.resource}.${operation.method} is missing`);
  return (method as Method).bind(resource);
}

describe('every operation of the contract', () => {
  for (const operation of operations) {
    it(`${operation.resource}.${operation.method} sends ${operation.http} ${operation.path}`, async () => {
      const fake = new FakeFetch().answer(
        operation.answers === 'nothing' ? 204 : 200,
        operation.answers === 'nothing' ? undefined : {},
      );
      const args: unknown[] = operation.path_params.map((name) => `${name}-1`);
      if (operation.body !== 'none') args.push({ probe: true });

      await methodOf(fake, operation)(...args);

      const sent = fake.at(0);
      const path = operation.path_params.reduce((p, name) => p.replace(`{${name}}`, `${name}-1`), operation.path);
      assert.equal(sent.method, operation.http);
      assert.equal(sent.url.pathname, `/v1${path}`);
      assert.deepEqual(sent.body, operation.body === 'none' ? undefined : { probe: true });
      assert.equal(sent.headers.has('Idempotency-Key'), operation.idempotent);
    });
  }

  it('leaves out a body that is optional when none is given', async () => {
    const optional = operations.find((operation) => operation.body === 'optional');
    assert.ok(optional !== undefined);
    const fake = new FakeFetch().answer(202, {});
    await methodOf(fake, optional)(...optional.path_params.map((name) => `${name}-1`));
    assert.equal(fake.at(0).body, undefined);
    assert.equal(fake.at(0).headers.get('Content-Type'), null);
  });
});
