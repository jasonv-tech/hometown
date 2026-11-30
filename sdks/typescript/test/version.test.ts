// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { it } from 'node:test';
import { API_VERSION, SDK_VERSION } from '../src/index.ts';

const json = (path: string): unknown => JSON.parse(readFileSync(new URL(path, import.meta.url), 'utf8'));

it('publishes the version package.json declares, in the YYYY.M.PATCH scheme', () => {
  assert.equal(SDK_VERSION, (json('../package.json') as { version: string }).version);
  assert.match(SDK_VERSION, /^20\d{2}\.(?:[1-9]|1[0-2])\.\d+$/);
});

it('pins an API version date', () => {
  assert.match(API_VERSION, /^20\d{2}-\d{2}-\d{2}$/);
});
