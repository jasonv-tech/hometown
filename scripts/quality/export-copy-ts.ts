// Visible text of React pages and features (JSX text, user-facing attributes, toast messages), and the
// texts of the portal's copy catalogs (*.en.json, *.es.json), one Markdown file per source and language
// for Vale. Usage: node export-copy-ts.ts <dir> <file>...
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import ts from 'typescript';

const SHOWN = new Set(['placeholder', 'title', 'aria-label', 'label', 'alt', 'description']);

function shownAttribute(node: ts.Node): string | null {
    if (!ts.isJsxAttribute(node) || !SHOWN.has(node.name.getText())) return null;

    return node.initializer && ts.isStringLiteral(node.initializer) ? node.initializer.text : null;
}

function toastMessage(node: ts.Node): string | null {
    if (!ts.isCallExpression(node) || !/^toast(\.\w+)?$/.test(node.expression.getText())) return null;
    const first = node.arguments[0];

    return first && (ts.isStringLiteral(first) || ts.isNoSubstitutionTemplateLiteral(first)) ? first.text : null;
}

function textsOf(file: string): string[] {
    const source = ts.createSourceFile(
        file,
        readFileSync(file, 'utf8'),
        ts.ScriptTarget.Latest,
        true,
        ts.ScriptKind.TSX,
    );
    const texts: string[] = [];
    const visit = (node: ts.Node): void => {
        const text = ts.isJsxText(node) ? node.text.trim() : (shownAttribute(node) ?? toastMessage(node));
        if (text) texts.push(text);
        ts.forEachChild(node, visit);
    };
    visit(source);

    return texts.filter((text) => /[A-Za-z]{2}/.test(text));
}

const [out, ...files] = process.argv.slice(2);
if (out === undefined) throw new Error('usage: node export-copy-ts.ts <dir> <file>...');
mkdirSync(out, { recursive: true });
/** A catalog's texts, with each {placeholder} read as a plain word so a sentence still parses. */
function catalogTexts(file: string): string[] {
    const catalog: unknown = JSON.parse(readFileSync(file, 'utf8'));
    if (typeof catalog !== 'object' || catalog === null) return [];
    return Object.values(catalog).map((text) => String(text).replace(/\{\w+\}/g, 'X'));
}

for (const file of files.filter((f) => f.endsWith('.json'))) {
    const language = file.endsWith('.es.json') ? 'es' : 'en';
    const texts = catalogTexts(file);
    if (texts.length > 0)
        writeFileSync(
            `${out}/${file.replaceAll('/', '__')}.${language}.md`,
            `<!-- ${file} -->\n\n${texts.join('\n\n')}\n`,
        );
}
for (const file of files.filter((f) => !f.endsWith('.json'))) {
    const texts = textsOf(file);
    if (texts.length > 0)
        // The source path rides in a comment: as a heading, Vale judged the path's capitalization.
        writeFileSync(`${out}/${file.replaceAll('/', '__')}.en.md`, `<!-- ${file} -->\n\n${texts.join('\n\n')}\n`);
}
