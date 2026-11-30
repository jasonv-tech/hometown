// public/openapi/postman.json: the contract as a Postman v2.1 collection, one folder per tag, each
// request with the contract's example body, the key in {{apiKey}} and a fresh Idempotency-Key.
// --check only says whether the file differs.
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '../..');
const target = join(root, 'public/openapi/postman.json');
const contract = JSON.parse(readFileSync(join(root, 'public/openapi/v1.json'), 'utf8'));
const methods = ['get', 'post', 'put', 'patch', 'delete'];
const examples = { id: '<id>', collection: 'jobs' };

const resolve = (param) =>
  param.$ref ? contract.components.parameters[param.$ref.replace('#/components/parameters/', '')] : param;

function request(path, method, operation, shared) {
  const params = [...shared, ...(operation.parameters ?? [])].map(resolve);
  const segments = path.split('/').filter(Boolean).map((part) => part.replace(/^\{(\w+)\}$/, ':$1'));
  const body = operation.requestBody?.content?.['application/json'];
  const header = [
    ...(params.some((p) => p.name === 'Idempotency-Key') ? [{ key: 'Idempotency-Key', value: '{{$guid}}' }] : []),
    ...(body ? [{ key: 'Content-Type', value: 'application/json' }] : []),
  ];
  const query = params
    .filter((p) => p.in === 'query')
    .map((p) => ({ key: p.name, value: String(p.example ?? p.schema?.example ?? ''), disabled: true, description: p.description }));
  const variable = params.filter((p) => p.in === 'path').map((p) => ({ key: p.name, value: examples[p.name] ?? '' }));
  const search = query.length > 0 ? `?${query.map((q) => `${q.key}=${q.value}`).join('&')}` : '';
  return {
    name: operation.summary,
    request: {
      method: method.toUpperCase(),
      header,
      url: { raw: `{{baseUrl}}/${segments.join('/')}${search}`, host: ['{{baseUrl}}'], path: segments, query, variable },
      ...(body ? { body: { mode: 'raw', raw: JSON.stringify(body.example ?? {}, null, 2), options: { raw: { language: 'json' } } } } : {}),
      description: operation.description,
    },
  };
}

const folders = new Map();
for (const [path, item] of Object.entries(contract.paths)) {
  for (const method of methods.filter((m) => item[m])) {
    const operation = item[method];
    // The keyless root only says where the documentation lives; it is not a call to try.
    if (operation.security?.length === 0) continue;
    const tag = operation.tags?.[0] ?? 'Other';
    if (!folders.has(tag)) folders.set(tag, []);
    folders.get(tag).push(request(path, method, operation, item.parameters ?? []));
  }
}

const collection = {
  info: {
    name: contract.info.title,
    description: 'Generated from https://api.wfskills.com/openapi/v1.json. Set apiKey to a hw_test_ key to try the sandbox.',
    schema: 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
  },
  auth: { type: 'bearer', bearer: [{ key: 'token', value: '{{apiKey}}', type: 'string' }] },
  variable: [
    { key: 'baseUrl', value: contract.servers[0].url },
    { key: 'apiKey', value: 'hw_test_...' },
  ],
  item: [...folders].map(([name, item]) => ({ name, item })),
};

const text = `${JSON.stringify(collection, null, 2)}\n`;
if (process.argv.includes('--check')) {
  if (readFileSync(target, 'utf8') !== text) {
    process.stderr.write('public/openapi/postman.json differs from the contract; run node scripts/sdks/postman.mjs\n');
    process.exit(1);
  }
} else {
  writeFileSync(target, text);
}
