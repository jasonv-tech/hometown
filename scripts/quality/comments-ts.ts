// Comment blocks of TypeScript files, one JSON line per block ({file, text}); comments.php judges
// them. Read from the syntax tree, so // inside a string, a regex or JSX text is not a comment.
import { readFileSync } from 'node:fs';
import ts from 'typescript';

interface Comment {
    pos: number;
    end: number;
    kind: ts.CommentKind;
}

function commentsOf(source: ts.SourceFile): Comment[] {
    const text = source.getFullText();
    const found = new Map<number, Comment>();
    const collect = (pos: number): void => {
        const ranges = [
            ...(ts.getLeadingCommentRanges(text, pos) ?? []),
            ...(ts.getTrailingCommentRanges(text, pos) ?? []),
        ];
        for (const range of ranges) found.set(range.pos, range);
    };
    const visit = (node: ts.Node): void => {
        if (ts.isJsxText(node)) return;
        collect(node.getFullStart());
        collect(node.getEnd());
        for (const child of node.getChildren(source)) visit(child);
    };
    visit(source);

    return [...found.values()].sort((a, b) => a.pos - b.pos);
}

// Consecutive single-line comments form one block, as in comments.php.
function blocksOf(file: string): string[] {
    const source = ts.createSourceFile(
        file,
        readFileSync(file, 'utf8'),
        ts.ScriptTarget.Latest,
        true,
        ts.ScriptKind.TSX,
    );
    const text = source.getFullText();
    const blocks: string[] = [];
    let run: string[] = [];
    let lastLine = -2;
    for (const comment of commentsOf(source)) {
        const line = source.getLineAndCharacterOfPosition(comment.pos).line;
        const body = text.slice(comment.pos, comment.end);
        const single = comment.kind === ts.SyntaxKind.SingleLineCommentTrivia;
        if (run.length > 0 && (!single || line !== lastLine + 1)) {
            blocks.push(run.join('\n'));
            run = [];
        }
        if (single) {
            run.push(body);
            lastLine = line;
        } else {
            blocks.push(body);
        }
    }
    if (run.length > 0) blocks.push(run.join('\n'));

    return blocks;
}

for (const file of process.argv.slice(2)) {
    for (const text of blocksOf(file)) process.stdout.write(`${JSON.stringify({ file, text })}\n`);
}
