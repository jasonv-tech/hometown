// docs-site/openapi.json: the public contract plus each request in curl, JavaScript, PHP and Python,
// once with the SDK and once over plain HTTP, and each operation's errors as one table of codes
// linking to their pages. src/theme/ApiExplorer shows one tab per sample, in this order.
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '../..');
const contract = JSON.parse(readFileSync(join(root, 'public/openapi/v1.json'), 'utf8'));
const { operations: sdkMethods } = JSON.parse(readFileSync(join(root, 'sdks/operations.json'), 'utf8'));
const base = 'https://api.wfskills.com/v1';
const bodies = {
  'post /estimates': { input: { text: 'sandbox:priced' } },
  'post /estimates/{id}/follow-up': { input: { messages: [{ role: 'customer', content: 'About 100 feet' }] } },
};
const ids = { estimates: 'est_<id>', customers: 'cus_<id>', webhook_endpoints: 'whe_<id>', events: 'evt_<id>', records: 'job-1042' };
const example = (path) => path.replace('{collection}', 'jobs').replace('{id}', ids[path.split('/')[1]] ?? '<id>');
// The request body of a sample: a fixed one above, or the contract's own example.
const bodyOf = (method, path, operation) =>
  bodies[`${method} ${path}`] ?? operation.requestBody?.content?.['application/json']?.example;

function samples(method, path, operation) {
  const url = `${base}${example(path) === '/' ? '' : example(path)}`;
  const body = bodyOf(method, path, operation);
  const json = body ? JSON.stringify(body) : null;
  const pretty = body ? JSON.stringify(body, null, 2) : null;
  const idempotent = operation.parameters?.some((p) => p.$ref === '#/components/parameters/IdempotencyKey') ?? false;
  const keyless = path === '/';
  const curl = [
    `curl${method === 'get' ? '' : ` -X ${method.toUpperCase()}`} ${url}`,
    ...(keyless ? [] : ['  -H "Authorization: Bearer $HOMETOWN_API_KEY"']),
    ...(idempotent ? ['  -H "Idempotency-Key: $(uuidgen)"'] : []),
    ...(json ? ['  -H "Content-Type: application/json"'] : []),
    ...(json ? [`  -d '${json}'`] : []),
  ].join(' \\\n');
  const jsHeaders = [
    ...(keyless ? [] : ['Authorization: `Bearer ${process.env.HOMETOWN_API_KEY}`']),
    ...(idempotent ? ["'Idempotency-Key': crypto.randomUUID()"] : []),
    ...(json ? ["'Content-Type': 'application/json'"] : []),
  ];
  const js = [
    `const response = await fetch('${url}', {`,
    `  method: '${method.toUpperCase()}',`,
    `  headers: { ${jsHeaders.join(', ')} },`,
    ...(pretty ? [`  body: JSON.stringify(${pretty.replace(/\n/g, '\n  ')}),`] : []),
    '});',
    'console.log(await response.json());',
  ].join('\n');
  const phpHeaders = [
    ...(keyless ? [] : ["'Authorization: Bearer '.getenv('HOMETOWN_API_KEY')"]),
    ...(idempotent ? ["'Idempotency-Key: '.bin2hex(random_bytes(16))"] : []),
    ...(json ? ["'Content-Type: application/json'"] : []),
  ];
  const php = [
    '<?php',
    `$request = curl_init('${url}');`,
    'curl_setopt_array($request, [',
    `    CURLOPT_CUSTOMREQUEST => '${method.toUpperCase()}',`,
    `    CURLOPT_HTTPHEADER => [${phpHeaders.join(', ')}],`,
    ...(json ? [`    CURLOPT_POSTFIELDS => '${json}',`] : []),
    '    CURLOPT_RETURNTRANSFER => true,',
    ']);',
    'echo curl_exec($request);',
  ].join('\n');
  const pyHeaders = [
    ...(keyless ? [] : ['"Authorization": f"Bearer {os.environ[\'HOMETOWN_API_KEY\']}"']),
    ...(idempotent ? ['"Idempotency-Key": str(uuid.uuid4())'] : []),
  ];
  const python = [
    `import os${idempotent ? ', uuid' : ''}`,
    'import requests',
    '',
    `response = requests.${method}(`,
    `    "${url}",`,
    `    headers={${pyHeaders.join(', ')}},`,
    ...(json ? [`    json=${json.replace(/true/g, 'True').replace(/false/g, 'False')},`] : []),
    ')',
    'print(response.json())',
  ].join('\n');

  const sdk = sdkSamples(path, operation, body);
  return [
    { lang: 'curl', label: 'curl', source: curl },
    ...(sdk ? [{ lang: 'nodejs', label: 'TypeScript SDK', source: sdk.typescript }] : []),
    { lang: 'nodejs', label: 'JavaScript', source: js },
    ...(sdk ? [{ lang: 'php', label: 'PHP SDK', source: sdk.php }] : []),
    { lang: 'php', label: 'PHP', source: php },
    ...(sdk ? [{ lang: 'python', label: 'Python SDK', source: sdk.python }] : []),
    { lang: 'python', label: 'Python', source: python },
  ];
}

// The same call through each SDK, from sdks/operations.json: resource.method, the path parameters in
// order, then the body. Operations no SDK carries (the root) have none.
const camel = (name) => name.replace(/_([a-z])/g, (_, c) => c.toUpperCase());
const snake = (name) => name.replace(/[A-Z]/g, (c) => `_${c.toLowerCase()}`);
// One-line literals of a JSON value in each language, with the spacing their style guides use.
const literal = (value, { open, close, pair, quote, none }) => {
  const write = (v) => {
    if (Array.isArray(v)) return `[${v.map(write).join(', ')}]`;
    if (v !== null && typeof v === 'object') return `${open}${Object.entries(v).map(([k, x]) => pair(k, write(x))).join(', ')}${close}`;
    if (typeof v === 'string') return quote(v);
    return v === null ? none : typeof v === 'boolean' && none === 'None' ? (v ? 'True' : 'False') : String(v);
  };
  return write(value);
};
const single = (text) => `'${text.replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;
const jsValue = (value) =>
  literal(value, { open: '{ ', close: ' }', pair: (k, v) => `${/^[a-z_][a-z0-9_]*$/i.test(k) ? k : single(k)}: ${v}`, quote: single, none: 'null' });
const pyValue = (value) =>
  literal(value, { open: '{', close: '}', pair: (k, v) => `${JSON.stringify(k)}: ${v}`, quote: JSON.stringify, none: 'None' });
const phpValue = (value) =>
  literal(value, { open: '[', close: ']', pair: (k, v) => `${single(k)} => ${v}`, quote: single, none: 'null' });

function sdkSamples(path, operation, body) {
  const target = sdkMethods[operation.operationId];
  if (!target) return null;
  const [resource, method] = target.split('.');
  const pathArgs = [...path.matchAll(/\{(\w+)\}/g)].map(([, name]) =>
    name === 'collection' ? 'jobs' : (ids[path.split('/')[1]] ?? '<id>'),
  );
  const returns = Object.keys(operation.responses ?? {}).some((status) => status.startsWith('2') && status !== '204');
  const ts = [...pathArgs.map((a) => `'${a}'`), ...(body ? [jsValue(body)] : [])].join(', ');
  const py = [...pathArgs.map((a) => `"${a}"`), ...(body ? [pyValue(body)] : [])].join(', ');
  const ph = [...pathArgs.map((a) => `'${a}'`), ...(body ? [phpValue(body)] : [])].join(', ');
  const call = {
    ts: `hometown.${resource}.${method}(${ts})`,
    py: `hometown.${snake(resource)}.${snake(method)}(${py})`,
    php: `$hometown->${resource}->${method}(${ph})`,
  };
  return {
    typescript: [
      "import { Hometown } from '@hometown-workforce/estimator';",
      '',
      'const hometown = new Hometown({ apiKey: process.env.HOMETOWN_API_KEY! });',
      '',
      returns ? `const answer = await ${call.ts};\nconsole.log(answer);` : `await ${call.ts};`,
    ].join('\n'),
    python: [
      'import os',
      '',
      'from hometown_estimator import Hometown',
      '',
      'hometown = Hometown(os.environ["HOMETOWN_API_KEY"])',
      '',
      returns ? `answer = ${call.py}\nprint(answer)` : call.py,
    ].join('\n'),
    php: [
      '<?php',
      'use Hometown\\Estimator\\Hometown;',
      '',
      "$hometown = new Hometown(getenv('HOMETOWN_API_KEY'));",
      '',
      returns ? `$answer = ${call.php};\nprint_r($answer);` : `${call.php};`,
    ].join('\n'),
  };
}

const errors = JSON.parse(readFileSync(join(root, 'docs-site/static/errors.json'), 'utf8'));

function errorTable(statuses) {
  const rows = errors
    .filter((e) => statuses.includes(String(e.status)))
    .sort((a, b) => a.status - b.status)
    .map((e) => `| ${e.status} | [\`${e.code}\`](/docs/errors/${e.slug}) | ${e.help.en.meaning.split('. ')[0].replace(/\.$/, '')}. |`);
  return ['Every error is a problem details body; `code` says which.', '', '| HTTP | Code | When |', '| --- | --- | --- |', ...rows].join('\n');
}

for (const [path, operations] of Object.entries(contract.paths)) {
  for (const [method, operation] of Object.entries(operations)) {
    if (!['get', 'post', 'put', 'patch', 'delete'].includes(method)) continue;
    operation['x-codeSamples'] = samples(method, path, operation);
    const statuses = Object.keys(operation.responses ?? {}).filter((status) => Number(status) >= 400);
    if (statuses.length > 0) {
      for (const status of statuses) delete operation.responses[status];
      operation.responses.default = { ...contract.components.responses.Problem, description: errorTable(statuses) };
    }
  }
}
writeFileSync(join(root, 'docs-site/openapi.json'), `${JSON.stringify(contract, null, 2)}\n`);
console.log('code samples written to docs-site/openapi.json');
