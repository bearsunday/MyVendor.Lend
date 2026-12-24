import { PhpCgiNode } from 'php-cgi-wasm/PhpCgiNode';
import phar from 'php-wasm-phar';
import sqlite from 'php-wasm-sqlite';
import mbstring from 'php-wasm-mbstring';
import { chmodSync, mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { demos } from './demos.mjs';

// node smoke.mjs <ja|en>
const demo = demos[process.argv[2]];
const database = `persist/${demo.name}.sqlite3`;
const sessionDir = `persist/${demo.name}-sessions`;

// PhpCgiNode keeps /persist in ./persist; start from the seed database every run.
rmSync('persist', { recursive: true, force: true });

const php = new PhpCgiNode({
    version: '8.5',
    docroot: '/',
    prefix: '/',
    sharedLibs: [phar, sqlite, mbstring],
    ini: 'sys_temp_dir=/tmp\ndisplay_errors=0\n',
});

const app = new Uint8Array(readFileSync(new URL(`../${demo.phar}`, import.meta.url)));

// Same as sw.js: a PHP instance refreshed after a non-zero exit has lost the phar.
async function loadApp() {
    if (!(await php.analyzePath('/index.php')).exists) {
        await php.writeFile('/index.php', app);
    }
}

// php-cgi-wasm passes PHP no request headers. Like sw.js, tell PHP where the request comes from in its environment.
async function request(method, path, body, site = 'same-origin') {
    const headers = body === undefined ? {} : { 'Content-Type': 'application/x-www-form-urlencoded' };
    php.env.HTTP_SEC_FETCH_SITE = site;
    await loadApp();
    const response = await php.request({ url: path, method, headers, body: body === undefined ? undefined : new Response(body).body });
    const html = await response.text();
    const location = response.headers.get('location');
    console.log(`${method} ${path} -> ${response.status} ${location ?? ''}`);
    if (response.status >= 500) {
        console.log(html.slice(0, 2000));
    }

    return { status: response.status, location, html };
}

const post = (path, fields, site) => request('POST', path, new URLSearchParams(fields).toString(), site);

function expect(ok, message) {
    if (!ok) {
        throw new Error(message);
    }
}

function csrf(html) {
    const field = html.match(/<input[^>]*type="hidden"[^>]*name="([^"]+)"[^>]*value="([^"]+)"/);
    expect(field !== null, 'the page has no CSRF field');

    return [[field[1], field[2]]];
}

let r = await request('GET', '/');
expect(r.status === 303 && r.location === '/loans', 'the start page does not go to the list');
r = await request('GET', '/loans');
expect(r.status === 200 && r.html.includes('class="goLoan"'), 'the list shows no sample loans');
expect(r.html.includes(`${demo.title}</title>`), 'the page is not in the language of the demo');
expect(r.html.includes('class="doCreateLoan"'), 'the list has no form to keep a loan');
expect(r.html.includes('/css/level3.css'), 'the app does not start with the finished look');
const token = csrf(r.html);

const item = 'Smoke umbrella';
const loan = [...token, ['itemName', item], ['borrowerName', 'Smoke friend'], ['lentOn', '']];
r = await post('/loans', loan, 'cross-site');
expect(r.status === 403, 'a form from another site is not refused');

r = await post('/loans', [...token, ['itemName', ''], ['borrowerName', 'x']]);
expect(r.status === 400 && r.html.includes(demo.badInput), 'a blank name is not refused in one sentence');

r = await post('/loans', loan);
expect(r.status === 303 && r.location?.startsWith('/loan?loanId='), 'keeping a loan does not go to the loan');
const kept = r.location;
r = await request('GET', kept);
expect(r.status === 200 && r.html.includes(item), 'the kept loan does not show its item');
expect(r.html.includes('data-returned="false"'), 'a new loan is already returned');
const loanId = kept.split('=')[1];

r = await post('/loan-return', [...csrf(r.html), ['loanId', loanId]]);
expect(r.status === 303 && r.location === kept, 'marking the loan as returned does not go back to it');
r = await request('GET', kept);
expect(r.html.includes('data-returned="true"'), 'the loan is not marked as returned');
r = await request('GET', '/loans');
expect(r.html.includes(item), 'the list does not show the kept loan');

// Reset before any error page: a failed request restarts PHP.
r = await request('GET', '/?reset');
expect(r.status === 200 && r.html.includes(demo.reset.done), 'a reset does not say so');
r = await request('GET', '/loans');
expect(r.status === 200 && !r.html.includes(item), 'the kept loan is still in the list after a reset');
r = await request('GET', kept);
expect(r.status === 404, 'the kept loan still opens after a reset');

// The rest runs with the wireframe look, through an error page.
r = await request('GET', '/?level=2');
expect(r.status === 303 && r.location === '/', 'choosing a look does not go to the start page');
r = await request('GET', '/loans');
expect(r.html.includes('/css/level2.css') && !r.html.includes('/css/level3.css'), 'the chosen look is not used');
r = await request('GET', '/no-such-page');
expect(r.status === 404 && r.html.includes('href="/loans"'), 'the not-found page has no way back');
r = await request('GET', '/loans');
expect(r.html.includes('/css/level2.css'), 'the chosen look is lost after an error page');

// A reset recovers a broken database.
writeFileSync(database, '');
r = await request('GET', '/loans');
expect(r.status >= 500, 'an empty database does not fail');
await request('GET', '/?reset');
r = await request('GET', '/loans');
expect(r.status === 200 && r.html.includes('class="goLoan"'), 'a reset does not bring the loans back');

// A reset that cannot copy the seed says so and keeps the sessions; one that keeps a session says it is incomplete.
const sessions = readdirSync(sessionDir);
// Read-only on the host: PHP's filesystem caches the file's node, so swapping the file for a directory would not show.
chmodSync(database, 0o444);
r = await request('GET', '/?reset');
chmodSync(database, 0o644);
expect(r.status === 500 && r.html.includes(demo.reset.noData), 'a failed copy is not reported');
expect(sessions.length > 0 && readdirSync(sessionDir).length === sessions.length, 'a failed reset deletes sessions');
mkdirSync(`${sessionDir}/stuck`);
r = await request('GET', '/?reset');
expect(r.status === 500 && r.html.includes(demo.reset.noSessions), 'a session left behind is not reported');
rmSync(`${sessionDir}/stuck`, { recursive: true });
r = await request('GET', '/?reset');
expect(r.status === 200 && r.html.includes(demo.reset.done), 'a reset after the failures does not succeed');

r = await request('GET', '/?level=3');
r = await request('GET', '/loans');
expect(r.html.includes('/css/level3.css'), 'the finished look does not come back');

console.log(`smoke test passed: ${demo.phar}`);
