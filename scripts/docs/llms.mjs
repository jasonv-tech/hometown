// After the build: a .md copy of each page next to its HTML, and llms.txt at the root listing them,
// so a coding assistant reads the same source a person does. English only; /es/ mirrors it.
import { mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const site = join(dirname(fileURLToPath(import.meta.url)), '../../docs-site');
const build = join(site, 'build');
const origin = 'https://developers.wfskills.com';

const front = (text) => {
  const m = text.match(/^---\n([\s\S]*?)\n---\n?/);
  const meta = Object.fromEntries((m?.[1] ?? '').split('\n').map((l) => l.split(/:\s(.*)/s).slice(0, 2)).filter((p) => p.length === 2));
  const unquote = (v) => (v ?? '').replace(/^"(.*)"$/, '$1');
  return { meta: { ...meta, title: unquote(meta.title), description: unquote(meta.description) }, body: m ? text.slice(m[0].length) : text };
};

const pages = [];
const walk = (dir) => {
  for (const entry of readdirSync(dir, { withFileTypes: true })) {
    const path = join(dir, entry.name);
    if (entry.isDirectory() && entry.name !== 'reference') walk(path);
    else if (/\.mdx?$/.test(entry.name)) pages.push(path);
  }
};
walk(join(site, 'docs'));

const listed = [];
for (const path of pages.sort()) {
  const { meta, body } = front(readFileSync(path, 'utf8'));
  const id = relative(join(site, 'docs'), path).replace(/\.mdx?$/, '');
  const route = meta.slug === '/' ? 'docs' : meta.slug?.startsWith('/') ? `docs${meta.slug}` : `docs/${id.replace(/\/index$/, '')}`;
  const markdown = `# ${meta.title}\n\n${meta.description}\n\n${body.replace(/^import .*$/gm, '').replace(/<ErrorList \/>/, '')}`.trim() + '\n';
  mkdirSync(dirname(join(build, `${route}.md`)), { recursive: true });
  writeFileSync(join(build, `${route}.md`), markdown);
  listed.push(`- [${meta.title}](${origin}/${route}.md): ${meta.description}`);
}

writeFileSync(
  join(build, 'llms.txt'),
  `# Hometown Estimate API\n\n> Hours, rate and a price range for home-service jobs, from a description or a photo. Base URL: https://api.wfskills.com/v1. Contract: https://api.wfskills.com/openapi/v1.json\n\n## Docs\n\n${listed.join('\n')}\n`,
);
console.log(`${listed.length} pages written as .md and listed in llms.txt`);
