// The fixtures every SDK test suite reads that come from the contract: the error catalog, and one row
// per operation with its HTTP method, path and parameters, so each suite calls every method it has.
// Usage: fixtures.mjs <prepared spec> <output folder>
import { readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const [specFile, out] = process.argv.slice(2);
const spec = JSON.parse(readFileSync(specFile, 'utf8'));
const write = (name, value) => writeFileSync(join(out, name), `${JSON.stringify(value, null, 2)}\n`);

const errors = spec.components.schemas.SdkErrorCatalog['x-sdk-errors'].map(({ code, status, title }) => ({ code, status, title }));
write('error-catalog.json', { $comment: "The API contract's error catalog.", errors });

const operations = [];
for (const [path, item] of Object.entries(spec.paths)) {
  for (const [http, op] of Object.entries(item).filter(([, value]) => value?.['x-sdk-method'] !== undefined)) {
    const params = [...(item.parameters ?? []), ...(op.parameters ?? [])].filter((p) => p.in === 'path');
    operations.push({
      resource: op['x-sdk-resource'],
      resource_snake: op['x-sdk-resource-snake'],
      method: op['x-sdk-method'],
      method_snake: op['x-sdk-method-snake'],
      http: http.toUpperCase(),
      path,
      path_params: params.map((p) => p.name),
      body: op.requestBody === undefined ? 'none' : op.requestBody.required === false ? 'optional' : 'required',
      idempotent: op['x-sdk-idempotent'],
      answers: Object.keys(op.responses).includes('204') ? 'nothing' : 'object',
    });
  }
}
write('operations.json', { $comment: 'Every operation of the API contract and the SDK method that calls it.', operations });
