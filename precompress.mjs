/**
 * Precompress built static assets so the web server can serve max-compression
 * siblings (nginx `gzip_static`) instead of recompressing every response at a
 * low level on the fly.
 *
 * Walks public/dist and writes a `.gz` (zlib level 9) sibling for every
 * compressible asset that actually shrinks. Runs as part of `make build`
 * after the webpack build.
 */
import { promises as fs } from "node:fs";
import { extname, join } from "node:path";
import { gzip, constants } from "node:zlib";
import { promisify } from "node:util";

const gzipAsync = promisify(gzip);

const ROOT = new URL("./public/dist", import.meta.url).pathname;
const COMPRESSIBLE = new Set([
  ".js", ".css", ".svg", ".json", ".map", ".html", ".txt", ".xml",
  ".ttf", ".otf", ".eot", ".ico",
]);
const MIN_BYTES = 1024;

async function* walk(dir) {
  for (const entry of await fs.readdir(dir, { withFileTypes: true })) {
    const path = join(dir, entry.name);
    if (entry.isDirectory()) yield* walk(path);
    else yield path;
  }
}

let files = 0;
let saved = 0;
for await (const path of walk(ROOT)) {
  if (!COMPRESSIBLE.has(extname(path))) continue;
  const source = await fs.readFile(path);
  if (source.length < MIN_BYTES) continue;
  const compressed = await gzipAsync(source, { level: constants.Z_BEST_COMPRESSION });
  // Only keep siblings that meaningfully shrink, mirroring what a server would do.
  if (compressed.length >= source.length * 0.95) continue;
  await fs.writeFile(`${path}.gz`, compressed);
  files += 1;
  saved += source.length - compressed.length;
}

console.log(`precompress: wrote ${files} .gz siblings, saved ${(saved / 1024 / 1024).toFixed(1)}MB`);
