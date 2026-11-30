// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

import { Resources } from './generated/resources.ts';
import { Transport } from './transport.ts';
import type { ClientOptions } from './options.ts';

/**
 * The Hometown Estimate API client.
 *
 * ```ts
 * const hometown = new Hometown({ apiKey: process.env.HOMETOWN_API_KEY! });
 * const estimate = await hometown.estimates.create({ input: { text: 'Paint a 12 by 14 ft bedroom' } });
 * ```
 */
export class Hometown extends Resources {
  constructor(options: ClientOptions) {
    super(new Transport(options));
  }
}
