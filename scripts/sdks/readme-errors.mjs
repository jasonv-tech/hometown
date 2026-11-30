// Writes the table of exceptions between <!-- errors:start --> and <!-- errors:end --> in an SDK's
// README, from the error catalog generate.sh extracts. With --check it only says whether it differs.
// Usage: readme-errors.mjs <README.md> <error-catalog.json> <class suffix> [--check]
import { readFileSync, writeFileSync } from 'node:fs';

const [readme, catalogFile, suffix, flag] = process.argv.slice(2);
const { errors } = JSON.parse(readFileSync(catalogFile, 'utf8'));
const className = (code) => `${code.replace(/(^|_)([a-z])/g, (_, __, c) => c.toUpperCase())}${suffix}`;
const rows = errors.map(({ code, status, title }) => `| \`${className(code)}\` | ${status} | \`${code}\` | ${title} |`);
const table = [`| ${suffix === 'Error' ? 'Error' : 'Exception'} | HTTP | Code | Meaning |`, '| --- | --- | --- | --- |', ...rows].join('\n');

const text = readFileSync(readme, 'utf8');
const section = /(<!-- errors:start -->\n)[\s\S]*?(<!-- errors:end -->)/;
if (!section.test(text)) {
  process.stderr.write(`${readme} has no <!-- errors:start --> and <!-- errors:end --> markers\n`);
  process.exit(1);
}
const next = text.replace(section, `$1\n${table}\n\n$2`);
if (flag === '--check') {
  if (next !== text) {
    process.stderr.write(`${readme}: the table of errors differs from the catalog\n`);
    process.exit(1);
  }
} else {
  writeFileSync(readme, next);
}
