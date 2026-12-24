import { build } from 'esbuild';
import { createHash } from 'node:crypto';
import { cpSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { demos } from './demos.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const app = join(here, '..');
const modules = join(here, 'node_modules');

rmSync(join(here, 'dist'), { recursive: true, force: true });

// The runtime names its wasm by content hash.
const worker = readFileSync(join(modules, 'php-cgi-wasm/php8.5-cgi-worker.mjs'), 'utf8');
const wasm = worker.match(/[a-f0-9]{40}\.wasm/)[0];
const page = readFileSync(join(here, 'index.html'), 'utf8');

for (const [lang, { phar, title }] of Object.entries(demos)) {
    const dist = join(here, 'dist', lang);
    mkdirSync(dist, { recursive: true });

    // The browser installs a new worker only when sw.js changes, so a new phar has to change it.
    const appVersion = createHash('sha256').update(readFileSync(join(app, phar))).digest('hex').slice(0, 16);

    await build({
        entryPoints: [join(here, 'sw.js')],
        bundle: true,
        format: 'esm',
        outfile: join(dist, 'sw.js'),
        target: ['es2022'],
        define: { APP_VERSION: JSON.stringify(appVersion) },
    });

    const copies = [
        [join(app, phar), 'app.phar'],
        [join(app, 'public/css'), 'css'],
        [join(modules, 'php-cgi-wasm', wasm), wasm],
        [join(modules, 'php-wasm-phar/php8.5-phar.so'), 'php8.5-phar.so'],
        [join(modules, 'php-wasm-sqlite/php8.5-sqlite.so'), 'php8.5-sqlite.so'],
        [join(modules, 'php-wasm-sqlite/php8.5-pdo-sqlite.so'), 'php8.5-pdo-sqlite.so'],
        [join(modules, 'php-wasm-sqlite/libsqlite3.so'), 'libsqlite3.so'],
        [join(modules, 'php-wasm-mbstring/php8.5-mbstring.so'), 'php8.5-mbstring.so'],
        [join(modules, 'php-wasm-mbstring/libonig.so'), 'libonig.so'],
    ];

    for (const [from, to] of copies) {
        cpSync(from, join(dist, to), { recursive: true });
    }

    writeFileSync(join(dist, 'index.html'), page.replace('{{lang}}', lang).replace('{{title}}', title));

    console.log(`built dist/${lang}/ with ${phar} ${appVersion}`);
}
