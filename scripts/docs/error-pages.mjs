// One page per error code, in English and Spanish, from docs-site/static/errors.json
// (php artisan platform:export-errors). The type URL of each error points at its page.
import { mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const site = join(dirname(fileURLToPath(import.meta.url)), '../../docs-site');
const errors = JSON.parse(readFileSync(join(site, 'static/errors.json'), 'utf8'));
const out = {
  en: join(site, 'docs/errors'),
  es: join(site, 'i18n/es/docusaurus-plugin-content-docs/current/errors'),
};
const words = {
  en: { meaning: 'What it means', fix: 'How to fix it', status: 'HTTP status', code: 'Code', all: 'All error codes' },
  es: { meaning: 'Qué significa', fix: 'Cómo resolverlo', status: 'Estado HTTP', code: 'Código', all: 'Todos los códigos de error' },
};

// MDX reads <your_key> as a tag: angle brackets in the help text are written as entities.
const prose = (text) => text.replaceAll('<', '&lt;').replaceAll('>', '&gt;');

for (const [language, dir] of Object.entries(out)) {
  mkdirSync(dir, { recursive: true });
  for (const name of ['generated']) rmSync(join(dir, name), { recursive: true, force: true });
  errors.forEach((error, index) => {
    const help = error.help[language];
    const w = words[language];
    const page = [
      '---',
      `title: ${JSON.stringify(help.title)}`,
      `description: ${JSON.stringify(`${error.status} ${error.code}: ${help.meaning.split('. ')[0].replace(/\.$/, '')}.`)}`,
      `sidebar_label: ${error.code}`,
      `sidebar_position: ${index + 2}`,
      '---',
      '',
      `${w.status}: **${error.status}**. ${w.code}: \`${error.code}\`.`,
      '',
      `## ${w.meaning}`,
      '',
      prose(help.meaning),
      '',
      `## ${w.fix}`,
      '',
      prose(help.fix),
      '',
      `[${w.all}](./index.mdx)`,
      '',
    ].join('\n');
    writeFileSync(join(dir, `${error.slug}.md`), page);
  });
}
console.log(`${errors.length} error pages written in English and Spanish`);
