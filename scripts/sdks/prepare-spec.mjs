// Copies public/openapi/v1.json into the shape the SDK templates read: each operation tagged by its
// SDK resource, with x-sdk-* names, and without the two headers the client sets itself. Fails when an
// operation has no row in sdks/operations.json, or a row names no operation.
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '../..');
const [out] = process.argv.slice(2);
if (!out) {
  process.stderr.write('usage: prepare-spec.mjs <output.json>\n');
  process.exit(2);
}

const spec = JSON.parse(readFileSync(join(root, 'public/openapi/v1.json'), 'utf8'));
const { operations } = JSON.parse(readFileSync(join(root, 'sdks/operations.json'), 'utf8'));
const clientHeaders = new Set(['#/components/parameters/IdempotencyKey', '#/components/parameters/Version']);
const methods = ['get', 'post', 'put', 'patch', 'delete'];
const problems = [];

const pascal = (name) => name.charAt(0).toUpperCase() + name.slice(1);
const snake = (name) => name.replace(/[A-Z]/g, (c) => `_${c.toLowerCase()}`);

// Python cannot name a parameter "from", so it takes the trailing underscore PEP 8 suggests; "id" and
// "type" become estimate_id, event_type and so on, so they do not shadow Python's id() and type().
const pythonKeywords = new Set(['class', 'def', 'from', 'global', 'import', 'in', 'is', 'lambda', 'pass', 'return']);
const pythonName = (param, resource) => {
  if (param.name === 'id' || param.name === 'type') return `${snake(resource).replace(/s$/, '')}_${param.name}`;
  return pythonKeywords.has(param.name) ? `${param.name}_` : param.name;
};
const named = (resource) => (param) =>
  param.$ref === undefined ? { ...param, 'x-sdk-python-name': pythonName(param, resource) } : param;

// Descriptions wrapped to 96 columns, for the docstrings and doc comments the templates write.
const wrap = (text) =>
  text.split('\n').flatMap((paragraph) => {
    const lines = [''];
    for (const word of paragraph.split(/\s+/).filter(Boolean)) {
      const last = lines.length - 1;
      if (lines[last] === '') lines[last] = word;
      else if (lines[last].length + word.length + 1 > 96) lines.push(word);
      else lines[last] = `${lines[last]} ${word}`;
    }
    return lines;
  });

const seen = new Set();
for (const [path, item] of Object.entries(spec.paths)) {
  let pathResource;
  for (const verb of methods.filter((m) => item[m])) {
    const op = item[verb];
    seen.add(op.operationId);
    if (!(op.operationId in operations)) {
      problems.push(`${verb.toUpperCase()} ${path} (${op.operationId}) has no row in sdks/operations.json`);
      continue;
    }
    const target = operations[op.operationId];
    if (target === null) {
      delete item[verb];
      continue;
    }
    const [resource, method] = target.split('.');
    const params = op.parameters ?? [];
    pathResource = resource;
    Object.assign(op, {
      tags: [resource],
      parameters: params.filter((p) => !clientHeaders.has(p.$ref)).map(named(resource)),
      'x-sdk-resource': resource,
      'x-sdk-resource-snake': snake(resource),
      'x-sdk-class': `${pascal(resource)}Resource`,
      'x-sdk-method': method,
      'x-sdk-method-snake': snake(method),
      'x-sdk-params': `${pascal(resource)}${pascal(method)}Params`,
      'x-sdk-idempotent': params.some((p) => p.$ref === '#/components/parameters/IdempotencyKey'),
      'x-sdk-label': ['account', 'balance'].includes(resource) ? `the ${resource}` : snake(resource).replaceAll('_', ' '),
      'x-sdk-summary': op.summary,
      'x-sdk-notes': op.description === undefined ? [] : wrap(op.description),
      // Errors reach the SDKs through the catalog, not through each operation's error responses.
      responses: Object.fromEntries(Object.entries(op.responses).filter(([status]) => Number(status) < 400)),
    });
  }
  if (!methods.some((m) => item[m])) delete spec.paths[path];
  else if (item.parameters !== undefined) item.parameters = item.parameters.map(named(pathResource));
}
for (const id of Object.keys(operations).filter((id) => !seen.has(id))) {
  problems.push(`sdks/operations.json names ${id}, which the contract does not have`);
}

// Each code of the catalog, with its status and title, read from the lines of ErrorCode's description.
// The generators drop string aliases, so the list rides on an internal object model the templates skip.
const errorCode = spec.components.schemas.ErrorCode;
const catalog = [...errorCode.description.matchAll(/^- `([a-z_]+)` \((\d{3})\): (.+)$/gm)];
spec.components.schemas.SdkErrorCatalog = {
  type: 'object',
  properties: { code: { type: 'string' } },
  'x-sdk-internal': true,
  'x-sdk-errors': catalog.map(([, code, status, title]) => ({
    code,
    status: Number(status),
    title,
    class: `${code.split('_').map(pascal).join('')}Error`,
  })),
};
// PHP keeps one class per file, so each code is also an internal model the PHP model template writes.
for (const { code, status, title, class: name } of spec.components.schemas.SdkErrorCatalog['x-sdk-errors']) {
  spec.components.schemas[name.replace(/Error$/, 'Exception')] = {
    type: 'object',
    properties: { code: { type: 'string' } },
    'x-sdk-internal': true,
    'x-sdk-exception': { code, status, title },
  };
}
const listed = new Set(catalog.map(([, code]) => code));
for (const code of errorCode['x-extensible-enum'].filter((c) => !listed.has(c))) {
  problems.push(`ErrorCode lists ${code} without a "- \`${code}\` (status): title" line in its description`);
}

// Open string enums (EstimateStatus, EventType, ErrorCode) are copied into each property that uses them;
// a lone const becomes a one-value enum, which every generator types; descriptions get x-sdk-doc lines.
const openEnums = Object.fromEntries(
  Object.entries(spec.components.schemas).filter(([, schema]) => schema['x-extensible-enum'] !== undefined),
);
const inline = (node) => {
  if (Array.isArray(node)) return node.map(inline);
  if (node === null || typeof node !== 'object') return node;
  // A null in an enum is the nullable type the generators already add; as a value it renders as ''.
  if (Array.isArray(node.enum) && node.enum.includes(null)) {
    return inline({ ...node, enum: node.enum.filter((value) => value !== null) });
  }
  if (typeof node.const === 'string' && node.enum === undefined) {
    const { const: value, ...rest } = node;
    return inline({ type: 'string', ...rest, enum: [value] });
  }
  const name = node.$ref?.replace('#/components/schemas/', '');
  if (name !== undefined && name in openEnums) {
    const { $ref: _ref, ...rest } = node;
    return inline({ ...openEnums[name], ...rest });
  }
  const copy = Object.fromEntries(Object.entries(node).map(([key, value]) => [key, inline(value)]));
  // Schemas and parameters: a parameter object has no type of its own, only "in".
  if (typeof node.description === 'string' && (node.type !== undefined || node.in !== undefined)) {
    copy['x-sdk-doc'] = wrap(node.description);
  }
  return copy;
};
spec.paths = inline(spec.paths);
spec.components.schemas = inline(spec.components.schemas);

// The problem document is read by the runtime, field by field; no SDK exports it as a model.
spec.components.schemas.Problem['x-sdk-internal'] = true;

// A model with a property Python cannot spell as an attribute ("from") is written in TypedDict's call form.
for (const schema of Object.values(spec.components.schemas)) {
  if (Object.keys(schema.properties ?? {}).some((name) => pythonKeywords.has(name))) {
    schema['x-sdk-python-functional'] = true;
  }
}

if (problems.length > 0) {
  process.stderr.write(`${problems.join('\n')}\n`);
  process.exit(1);
}

writeFileSync(out, `${JSON.stringify(spec, null, 2)}\n`);
