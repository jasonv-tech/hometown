// The built site on 127.0.0.1, compressed and resolved the way nginx serves developers.wfskills.com,
// so links, Playwright and Lighthouse measure what readers get. Usage: node serve.mjs <port>
import { createReadStream, existsSync, statSync } from 'node:fs';
import { createServer } from 'node:http';
import { extname, join, normalize } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createGzip } from 'node:zlib';

const root = fileURLToPath(new URL('../../docs-site/build', import.meta.url));
const port = Number(process.argv[2] ?? 3333);
const types = {
  '.html': 'text/html; charset=utf-8', '.js': 'application/javascript', '.css': 'text/css', '.json': 'application/json',
  '.md': 'text/markdown; charset=utf-8', '.txt': 'text/plain; charset=utf-8', '.svg': 'image/svg+xml', '.png': 'image/png',
  '.ico': 'image/x-icon', '.woff2': 'font/woff2', '.xml': 'application/xml',
};
const file = (path) => [path, `${path}.html`, join(path, 'index.html')].find((p) => existsSync(p) && statSync(p).isFile());

createServer((request, response) => {
  const path = normalize(decodeURIComponent(new URL(request.url ?? '/', 'http://x').pathname));
  const found = file(join(root, path)) ?? join(root, '404.html');
  const type = types[extname(found)] ?? 'application/octet-stream';
  const compress = /gzip/.test(request.headers['accept-encoding'] ?? '') && !type.startsWith('image/png') && !type.startsWith('font/');
  response.writeHead(found.endsWith('404.html') && !path.endsWith('404.html') ? 404 : 200, {
    'Content-Type': type,
    ...(compress ? { 'Content-Encoding': 'gzip' } : {}),
    ...(path.startsWith('/assets/') ? { 'Cache-Control': 'public, max-age=31536000, immutable' } : {}),
  });
  const stream = createReadStream(found);
  (compress ? stream.pipe(createGzip()) : stream).pipe(response);
}).listen(port, '127.0.0.1');
