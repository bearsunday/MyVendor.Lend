import { PhpCgiWebBase } from 'php-cgi-wasm/PhpCgiWebBase.mjs';
import Php85CgiWorker from 'php-cgi-wasm/php8.5-cgi-worker.mjs';
import mbstring from 'php-wasm-mbstring';
import phar from 'php-wasm-phar';
import sqlite from 'php-wasm-sqlite';

// PhpCgiWorker would bundle the runtimes of every PHP version.
class PhpCgiWorker85 extends PhpCgiWebBase {
    constructor(args = {}) {
        super(Promise.resolve({ default: Php85CgiWorker }), { version: '8.5', ...args });
    }
}

// The app links to root paths such as /loans. The site serves it below a base path,
// which the worker takes off each request and puts back on each link and redirect.
const base = self.location.pathname.replace(/\/sw\.js$/, '');
const rootPathAttribute = /(\s(?:href|action|src)=")\/(?!\/)/g;
const fileName = /\.\w+$/;

const php = new PhpCgiWorker85({
    docroot: '/',
    prefix: '/',
    sharedLibs: [phar, sqlite, mbstring],
    ini: 'sys_temp_dir=/tmp\ndisplay_errors=0\n',
});

// A new worker and a PHP instance refreshed after a non-zero exit both start with an
// empty filesystem. The files option does not help: its download is not awaited.
// build.mjs names the app.phar this worker runs (APP_VERSION, its hash); the marker file says
// the loaded phar is that one, and the query keeps an HTTP-cached older phar out.
const appMarker = `/app-${APP_VERSION}`;

async function loadApp() {
    // Both: PHP can restart between the two writes below, leaving a marker without the app.
    if ((await php.analyzePath(appMarker)).exists && (await php.analyzePath('/index.php')).exists) {
        return;
    }
    const response = await fetch(`app.phar?${APP_VERSION}`);
    if (!response.ok) {
        throw new Error(`app.phar: HTTP ${response.status}`);
    }
    await php.writeFile('/index.php', new Uint8Array(await response.arrayBuffer()));
    await php.writeFile(appMarker, new Uint8Array());
}

// The forms check Sec-Fetch-Site, but the worker does not see it and php-cgi-wasm passes PHP no request headers.
// The referrer is the page that sent the request: only the app's own origin is same-origin. PHP reads the
// environment of the instance, so requests set it and run one at a time.
let queue = Promise.resolve();

function serve(request, path) {
    const run = queue.then(() => serveNow(request, path));
    queue = run.catch(() => {});

    return run;
}

function fetchSite(request) {
    return URL.parse(request.referrer)?.origin === self.location.origin ? 'same-origin' : 'cross-site';
}

async function serveNow(request, path) {
    const init = { method: request.method, headers: request.headers };
    if (request.method !== 'GET' && request.method !== 'HEAD') {
        init.body = await request.arrayBuffer();
    }
    await loadApp();
    php.env.HTTP_SEC_FETCH_SITE = fetchSite(request);
    const response = await php.request(new Request(self.location.origin + path, init));
    if (!(response instanceof Response)) {
        return new Response(String(response ?? 'Not Found'), { status: 404 });
    }

    return withBase(response);
}

async function withBase(response) {
    const headers = new Headers(response.headers);
    headers.delete('Content-Length');
    const location = headers.get('Location');
    if (location?.startsWith('/') && !location.startsWith('//')) {
        headers.set('Location', base + location);
    }
    const init = { status: response.status, statusText: response.statusText, headers };
    if (!headers.get('Content-Type')?.startsWith('text/html')) {
        return new Response(response.body, init);
    }
    const html = (await response.text()).replace(rootPathAttribute, `$1${base}/`);

    return new Response(html, init);
}

self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin || !url.pathname.startsWith(base + '/')) {
        return;
    }
    const path = url.pathname.slice(base.length);
    // The files the site serves: sw.js, app.phar, the runtime, CSS. The start page
    // index.html is what the server returns for / before the worker controls the page.
    if (fileName.test(path)) {
        return;
    }
    event.respondWith(serve(event.request, path + url.search));
});
self.addEventListener('message', event => php.handleMessageEvent(event));
