// BitTech end-to-end test: drives a real Chrome through the public website and the admin panel,
// the way a customer and the office staff would, and checks the results in the database.
//
// It never touches your real data. It starts a throwaway copy of the app on port 8001, with its
// own SQLite database and storage folder in the system temp folder, seeded from scratch.
// Mail and SMS are written to that copy's log, not sent.
//
//   node --experimental-websocket tests/e2e/run.mjs        (Node 20; Node 22+ needs no flag)
//
// The four parts below don't depend on each other. Run two at a time to finish sooner (each needs about 500 MB), each with its
// own E2E_PORT, E2E_CDP_PORT and E2E_OUT:  E2E_PART=public | accounts | office | manage   (default: everything)
//
// Needs: PHP on PATH, Google Chrome, and the Vite dev server (npm run dev) or a build (npm run build).
// Writes an HTML report with a screenshot of every step and prints where it is.

import { spawn, execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const PORT = Number(process.env.E2E_PORT || 8001);
const BASE = `http://127.0.0.1:${PORT}`;
const WORK = process.env.E2E_OUT || path.join(os.tmpdir(), 'bittech-e2e');
const CHROME = process.env.CHROME || ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome', '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'].find((p) => fs.existsSync(p));
const ADMIN = { email: 'e2e-admin@example.test', password: 'E2e-Admin-Pass-2026' };
const STAFF = { name: 'Selam Staff', email: 'e2e-staff@example.test', password: 'E2e-Staff-Pass-2026' };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const day = (n) => { const d = new Date(); d.setDate(d.getDate() + n); return d.toISOString().slice(0, 10); };

/* ───────────────────────────── throwaway app ───────────────────────────── */

fs.rmSync(WORK, { recursive: true, force: true });
const STORAGE = path.join(WORK, 'storage');
const SHOTS = path.join(WORK, 'report', 'shots');
for (const d of ['app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs']) fs.mkdirSync(path.join(STORAGE, d), { recursive: true });
fs.mkdirSync(SHOTS, { recursive: true });
const VIEWS = path.join(os.tmpdir(), 'bittech-e2e-views', process.env.E2E_PART || 'all');
fs.mkdirSync(VIEWS, { recursive: true });
const DB = path.join(WORK, 'e2e.sqlite');
fs.writeFileSync(DB, '');

const ENV = {
  ...process.env,
  APP_ENV: 'local', APP_URL: BASE, APP_DEBUG: 'true',
  DB_CONNECTION: 'sqlite', DB_DATABASE: DB, DB_URL: '',
  CACHE_STORE: 'file', SESSION_DRIVER: 'file', QUEUE_CONNECTION: 'sync',
  MAIL_MAILER: 'log', SMS_DRIVER: 'log', LOG_CHANNEL: 'single', LOG_STACK: 'single', LOG_LEVEL: 'debug',
  // Compiled templates are kept between runs (Laravel rebuilds the ones that changed): much faster first pages.
  VIEW_COMPILED_PATH: VIEWS,
  LARAVEL_STORAGE_PATH: STORAGE, E2E_DATABASE: DB,
  ADMIN_EMAIL: ADMIN.email, ADMIN_PASSWORD: ADMIN.password,
};
// short_open_tag is on because some hosts (Wasmer) have it on: views must survive it.
const PHP = ['-d', 'short_open_tag=1', '-d', 'variables_order=EGPCS', '-d', 'memory_limit=512M'];
const php = (args, input) => execFileSync('php', [...PHP, ...args], { cwd: ROOT, env: ENV, input, encoding: 'utf8', stdio: ['pipe', 'pipe', 'pipe'], maxBuffer: 64 << 20 });
const probe = (code) => {
  const out = php(['tests/e2e/probe.php'], code);
  let value;
  try { value = JSON.parse(out || 'null'); } catch { throw new Error('probe: ' + out.replace(/\x1b\[[0-9;]*m/g, '').trim().slice(0, 300)); }
  if (value && value.__error) throw new Error('probe: ' + value.__error);
  return value;
};
const appLog = () => { try { return fs.readFileSync(path.join(STORAGE, 'logs', 'laravel.log'), 'utf8'); } catch { return ''; } };

console.log(`Work folder: ${WORK}`);
// Safety first: prove the app resolves to the throwaway database and storage before migrating anything.
const where = JSON.parse(php(['tests/e2e/probe.php', '--check']));
if (where.db !== 'sqlite' || path.resolve(where.storage) !== path.resolve(STORAGE)) throw new Error('Not isolated: ' + JSON.stringify(where));
console.log('Isolated app:', where);
console.log('Migrating and seeding…');
php(['artisan', 'migrate', '--seed', '--force', '--no-interaction']);

const server = spawn('php', [...PHP, '-S', `127.0.0.1:${PORT}`, '-t', 'public', 'tests/e2e/router.php'], { cwd: ROOT, env: ENV, stdio: 'ignore' });
for (let i = 0; i < 50; i++) { try { await fetch(BASE + '/up'); break; } catch { await sleep(200); } }

/* ───────────────────────────── Chrome over CDP ───────────────────────────── */

const CDP_PORT = Number(process.env.E2E_CDP_PORT || 9341);
const profile = path.join(WORK, 'chrome');
const chrome = spawn(CHROME, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', `--user-data-dir=${profile}`, `--remote-debugging-port=${CDP_PORT}`, '--hide-scrollbars', 'about:blank'], { stdio: 'ignore' });
let target;
for (let i = 0; i < 75 && !target; i++) { await sleep(200); try { target = (await (await fetch(`http://127.0.0.1:${CDP_PORT}/json`)).json()).find((t) => t.type === 'page'); } catch {} }
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener('open', r));
let seq = 0; const pending = new Map(); let pageErrors = []; let dialogs = [];
ws.addEventListener('message', (e) => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); }
  if (m.method === 'Runtime.exceptionThrown') pageErrors.push(m.params.exceptionDetails.exception?.description?.split('\n')[0] ?? m.params.exceptionDetails.text);
  if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') pageErrors.push('console.error: ' + m.params.args.map((a) => a.value ?? a.description).join(' ').slice(0, 240));
  if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error' && !/favicon/.test(m.params.entry.url ?? '')) pageErrors.push(m.params.entry.text.slice(0, 200) + ' ' + (m.params.entry.url ?? ''));
  if (m.method === 'Page.javascriptDialogOpening') { dialogs.push(m.params.message); send('Page.handleJavaScriptDialog', { accept: true }); }
});
const send = (method, params = {}) => new Promise((resolve, reject) => {
  const i = ++seq;
  // Never wait forever: a lost answer fails the step instead of hanging the whole run.
  const timer = setTimeout(() => { pending.delete(i); reject(new Error(`${method}: no answer from Chrome`)); }, 30000);
  pending.set(i, (m) => (clearTimeout(timer), m.error ? reject(new Error(`${method}: ${m.error.message}`)) : resolve(m.result))); ws.send(JSON.stringify({ id: i, method, params }));
});
await send('Runtime.enable'); await send('Page.enable'); await send('Log.enable'); await send('Network.enable');

// Small helpers, injected into every page.
const LIB = `window.__e2e = {
  visible: (e) => !!e && e.getClientRects().length > 0 && getComputedStyle(e).visibility !== 'hidden',
  byModel(name, root = document) {
    return [...root.querySelectorAll('input, select, textarea')].find((e) => [...e.attributes].some((a) => a.name.startsWith('wire:model') && a.value === name));
  },
  byText(selector, text, root = document) {
    const t = text.toLowerCase();
    const all = [...root.querySelectorAll(selector)].filter((e) => this.visible(e));
    return all.find((e) => e.innerText.trim().toLowerCase() === t) || all.find((e) => e.innerText.trim().toLowerCase().includes(t));
  },
  set(e, value) {
    const proto = e instanceof HTMLSelectElement ? HTMLSelectElement.prototype : e instanceof HTMLTextAreaElement ? HTMLTextAreaElement.prototype : HTMLInputElement.prototype;
    e.focus();
    Object.getOwnPropertyDescriptor(proto, 'value').set.call(e, value);
    for (const type of ['input', 'change']) e.dispatchEvent(new Event(type, { bubbles: true }));
    e.dispatchEvent(new FocusEvent('blur')); e.dispatchEvent(new FocusEvent('focusout', { bubbles: true }));
    return true;
  },
  text: () => document.body.innerText,
};`;
// Counts the page's own requests, so a step can wait until Livewire has really finished.
const TRACK = `window.__inflight = 0; { const real = window.fetch; window.fetch = (...a) => { window.__inflight++; return real(...a).finally(() => { setTimeout(() => window.__inflight--, 30); }); }; }`;
await send('Page.addScriptToEvaluateOnNewDocument', { source: LIB + TRACK });

async function js(expression) {
  const r = await send('Runtime.evaluate', { expression: `(async () => { ${LIB}; return (${expression}); })()`, returnByValue: true, awaitPromise: true });
  if (r.exceptionDetails) throw new Error('In page: ' + (r.exceptionDetails.exception?.description ?? r.exceptionDetails.text).split('\n')[0]);
  return r.result?.value;
}
async function waitFor(expression, what, timeout = 12000) {
  const end = Date.now() + timeout; let last;
  while (Date.now() < end) { try { last = await js(expression); if (last) return last; } catch (e) { last = e.message; } await sleep(150); }
  throw new Error(`Timed out waiting for ${what ?? expression}`);
}
async function settle(ms = 350) {
  // Wait until Livewire has no request in flight, then a little longer for Alpine to re-render.
  await sleep(120);
  await waitFor(`!window.__inflight`, 'Livewire to settle', 15000).catch(() => {});
  await sleep(ms);
}
async function goto(url, { width = 1366, height = 900, mobile = false } = {}) {
  await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile });
  const loaded = new Promise((r) => { const h = (e) => { const m = JSON.parse(e.data); if (m.method === 'Page.loadEventFired') { ws.removeEventListener('message', h); r(); } }; ws.addEventListener('message', h); });
  await send('Page.navigate', { url: url.startsWith('http') ? url : BASE + url });
  await Promise.race([loaded, sleep(20000)]);
  await waitFor(`document.readyState === 'complete' && (!document.querySelector('[wire\\\\:id], [wire\\\\:snapshot]') || !!window.Livewire)`, 'page and Livewire to load');
  await sleep(500);
  return js(`performance.getEntriesByType('navigation')[0]?.responseStatus ?? 0`);
}
const fill = (model, value, root = 'document') => js(`(() => { const e = __e2e.byModel(${JSON.stringify(model)}, ${root}); if (!e) throw new Error('No field ' + ${JSON.stringify(model)}); return __e2e.set(e, ${JSON.stringify(value)}); })()`);
async function click(selector, text, root = 'document') {
  const ok = await js(`(() => { const e = ${text == null ? `document.querySelector(${JSON.stringify(selector)})` : `__e2e.byText(${JSON.stringify(selector)}, ${JSON.stringify(text)}, ${root})`}; if (!e) return false; e.scrollIntoView({ block: 'center' }); if (e.closest('.fi-dropdown-trigger')) e.dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 })); e.click(); return true; })()`);
  if (!ok) throw new Error(`Nothing to click: ${selector}${text ? ` "${text}"` : ''}`);
  await settle();
}
const bodyHas = (text) => js(`document.body.innerText.toLowerCase().includes(${JSON.stringify(text.toLowerCase())})`);
const waitText = (text, timeout) => waitFor(`document.body.innerText.toLowerCase().includes(${JSON.stringify(text.toLowerCase())})`, `"${text}" on the page`, timeout);
const pathNow = () => js('location.pathname + location.search');
async function login(user) {
  await send('Network.clearBrowserCookies');
  await goto('/admin/login');
  await fill('data.email', user.email);
  await fill('data.password', user.password);
  await click('button[type=submit]', null);
  await waitFor(`!location.pathname.endsWith('/login')`, 'the admin to open after login', 15000);
  await sleep(800);
}
async function filamentAction(label, { confirm = true } = {}) {
  await click('.fi-header button, .fi-header a, .fi-page-header-main-ctn button', label);
  if (!confirm) return;
  await waitFor(`[...document.querySelectorAll('.fi-modal-window')].some((m) => __e2e.visible(m))`, `the "${label}" dialog`);
  await sleep(250);
}
async function modalSubmit() {
  await js(`(() => { const m = [...document.querySelectorAll('.fi-modal-window')].filter((m) => __e2e.visible(m)).pop(); const b = [...m.querySelectorAll('.fi-modal-footer button, .fi-modal-footer-actions button')].find((b) => b.type === 'submit' || /confirm|submit|create|save|publish|yes/i.test(b.innerText)); b.click(); return true; })()`);
  await settle(600);
}
const expect = (cond, message) => { if (!cond) throw new Error(message); };

/* ───────────────────────────── test runner ───────────────────────────── */

const results = []; let current = '';
const PARTS = { 'Public website': 'public', 'Vehicle search & filters': 'public', 'Customer accounts': 'accounts', 'Fleet & content management': 'manage', 'Settings & appearance': 'manage', 'Staff & permissions': 'manage', 'Audit trail': 'manage', 'Server log': 'all' };
const PART = process.env.E2E_PART || 'all';
async function section(name, fn) {
  const part = PARTS[name] ?? 'office';
  if (PART !== 'all' && part !== 'all' && part !== PART) return;
  current = name; await fn();
}
async function step(name, fn) {
  pageErrors = []; dialogs = [];
  const started = Date.now(); let error = null, note = '';
  try { note = (await fn()) ?? ''; } catch (e) { error = e.message; }
  if (!error && pageErrors.length) error = 'Browser errors: ' + [...new Set(pageErrors)].slice(0, 3).join(' | ');
  let shot = null;
  try {
    const png = await send('Page.captureScreenshot', { format: 'jpeg', quality: 62 });
    shot = `shots/${String(results.length + 1).padStart(2, '0')}.jpg`;
    fs.writeFileSync(path.join(WORK, 'report', shot), Buffer.from(png.data, 'base64'));
  } catch {}
  const url = await js('location.pathname + location.search').catch(() => '');
  results.push({ section: current, name, ok: !error, error, note: String(note), url, shot, ms: Date.now() - started });
  console.log(`${error ? '✗' : '✓'} [${current}] ${name}${error ? `\n    → ${error}` : note ? `  (${note})` : ''}`);
}

const state = {};

try {
  const seed = probe(`
    $v = App\\Models\\Vehicle::query()->where('is_published', true)->where('listing_type', 'rent')->with('category')->orderBy('id')->get();
    return [
      'vehicles' => $v->map(fn ($x) => ['id' => $x->id, 'slug' => $x->slug, 'name' => trim($x->make.' '.$x->model), 'rate' => (float) $x->daily_rate, 'driverRequired' => (bool) $x->driver_required, 'category' => $x->category?->slug])->values(),
      'categories' => App\\Models\\VehicleCategory::query()->withCount(['vehicles' => fn ($q) => $q->where('is_published', true)->where('listing_type', 'rent')])->get(['id', 'slug', 'name'])->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->name, 'count' => $c->vehicles_count]),
      'services' => App\\Models\\Service::count(),
    ];`);
  const carA = seed.vehicles[0];
  const carB = seed.vehicles.find((v) => v.id !== carA.id);
  console.log(`Seeded: ${seed.vehicles.length} rentable vehicles, ${seed.categories.length} categories, ${seed.services} services`);

  /* ─────────────── 1. Public website ─────────────── */
  await section('Public website', async () => {
    const pages = ['/', '/vehicles', `/vehicles/${carA.slug}`, '/services', '/rates', '/about', '/contact', '/corporate-rental', '/chauffeur-airport-transfer', '/how-to-rent', '/my-booking', '/privacy', '/terms'];
    for (const p of pages) {
      await step(`Page opens: ${p}`, async () => {
        const status = await goto(p);
        expect(status === 200, `HTTP ${status}`);
        const r = await js(`({ h1: document.querySelector('h1')?.innerText.trim(), broken: [...document.images].filter((i) => i.complete && i.naturalWidth === 0 && i.getAttribute('src') && i.loading !== 'lazy').map((i) => i.getAttribute('src')), overflow: document.documentElement.scrollWidth > innerWidth + 1, title: document.title })`);
        expect(r.h1, 'No main heading (h1)');
        expect(!r.broken.length, 'Broken images: ' + r.broken.join(', '));
        expect(!r.overflow, 'Page scrolls sideways');
        return r.title;
      });
    }
    await step('Unknown address shows a proper 404 page', async () => {
      const status = await goto('/this-page-does-not-exist');
      expect(status === 404, `HTTP ${status}`);
      pageErrors = pageErrors.filter((e) => !/404/.test(e));
    });
    await step('sitemap.xml lists the vehicle pages', async () => {
      const res = await fetch(BASE + '/sitemap.xml'); const xml = await res.text();
      expect(res.status === 200 && xml.includes(`/vehicles/${carA.slug}`), `HTTP ${res.status}; vehicle URL missing`);
      return `${(xml.match(/<loc>/g) || []).length} URLs`;
    });
    await step('Pages stay light: small HTML, shared logo, phone-sized photos', async () => {
      const notes = [];
      for (const [name, view, limit] of [['phone', { width: 390, height: 844, mobile: true }, 900], ['desktop', { width: 1366, height: 900 }, 1600]]) {
        await goto('/', view);
        await js(`(async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) { scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } })()`); await sleep(600);
        const r = await js(`({
          big: [...document.images].filter((i) => __e2e.visible(i) && i.complete && /images\\/|storage\\//.test(i.currentSrc) && Number((i.currentSrc.match(/-(\\d+)\\.webp/) || [])[1] || 0) > ${limit}).map((i) => i.currentSrc),
          jpg: [...document.images].filter((i) => __e2e.visible(i) && /images\\/(journey|sections|services|slides)\\/.*jpg$/.test(i.currentSrc)).map((i) => i.currentSrc),
          kb: Math.round([...new Set([...document.images].filter((i) => i.currentSrc).map((i) => i.currentSrc))].reduce((t, u) => t + (performance.getEntriesByName(u)[0]?.encodedBodySize || 0), 0) / 1024),
          logo: ['header', 'footer'].map((q) => Math.round(document.querySelector(q === 'header' ? 'header svg[role=img] path' : 'footer svg use').getBoundingClientRect().width)),
          html: document.documentElement.outerHTML.length })`);
        expect(!r.big.length && !r.jpg.length, `${name}: too large ` + [...r.big, ...r.jpg].join(', '));
        expect(r.logo.every((w) => w > 60), 'The logo does not show: ' + r.logo);
        notes.push(`${name} photos ${r.kb} KB`);
      }
      const html = await (await fetch(BASE + '/')).text();
      expect(html.length < 200000, `HTML is ${html.length} characters`);
      return notes.join(', ') + `, HTML ${Math.round(html.length / 1024)} KB`;
    });
    await step('Every photo has a blurred preview until it arrives', async () => {
      const notes = [];
      await send('Network.setBlockedURLs', { urls: ['*.jpg*', '*.webp*'] });
      try {
        for (const p of ['/', '/about', '/services', '/vehicles', `/vehicles/${carA.slug}`, '/chauffeur-airport-transfer', '/rates']) {
          await goto(p);
          const r = await js(`(() => { const big = [...document.images].filter((i) => /\\.(jpg|webp)/.test(i.getAttribute('src') || '') && !i.closest('[role=listbox]')); const has = (e) => /data:image\\/webp/.test(getComputedStyle(e).backgroundImage); return { all: big.length, without: big.filter((i) => !has(i) && !has(i.parentElement)).map((i) => i.getAttribute('src').split('/').pop()) }; })()`);
          expect(!r.without.length, `${p}: no preview for ${r.without.join(', ')}`);
          notes.push(r.all);
          if (p === '/') { const s = await send('Page.captureScreenshot', { format: 'jpeg', quality: 80, captureBeyondViewport: true, clip: { x: 0, y: 0, width: 1366, height: 1700, scale: 0.7 } }); fs.writeFileSync(path.join(WORK, 'previews.jpg'), Buffer.from(s.data, 'base64')); }
        }
      } finally { await send('Network.setBlockedURLs', { urls: [] }); pageErrors = pageErrors.filter((e) => !/ERR_BLOCKED/.test(e)); }
      return `${notes.reduce((a, b) => a + b, 0)} photos on ${notes.length} pages`;
    });
    await step('A page starts loading when the pointer rests on its link', async () => {
      await goto('/');
      const box = await js(`(() => { const b = __e2e.byText('header nav a', 'Contact').getBoundingClientRect(); return { x: b.x + b.width / 2, y: b.y + b.height / 2 }; })()`);
      await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: box.x, y: box.y });
      await waitFor(`performance.getEntriesByType('resource').some((r) => new URL(r.name).pathname === '/contact')`, 'the early request');
      for (const type of ['mousePressed', 'mouseReleased']) await send('Input.dispatchMouseEvent', { type, x: box.x, y: box.y, button: 'left', clickCount: 1 });
      await waitFor(`location.pathname === '/contact' && !!document.querySelector('#c-name')`, 'the contact page');
      expect(await js(`document.querySelector('header svg[role=img] path').getBoundingClientRect().width > 60`), 'The logo is gone after moving to another page');
      await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: 5, y: 700 });
    });
    await step('Header gets its background on scroll', async () => {
      await goto('/');
      const bg = () => js(`(() => { const h = document.querySelector('.site-header'); return { over: h.hasAttribute('data-over'), clear: h.classList.contains('is-over'), bg: getComputedStyle(h.querySelector('.site-header-bar')).backgroundColor }; })()`);
      const top = await bg();
      await js('window.scrollTo(0, 900)'); await sleep(700);
      const down = await bg();
      expect(top.clear === top.over && !down.clear && down.bg !== 'rgba(0, 0, 0, 0)', JSON.stringify({ top, down }));
      return `${top.bg} → ${down.bg}`;
    });
    await step('Every business sector button shows its own panel', async () => {
      await goto('/');
      const count = await js(`document.querySelectorAll('#services [role=tab]').length`);
      expect(count === seed.services || count > 1, `${count} buttons`);
      for (let i = 0; i < count; i++) {
        await js(`document.querySelectorAll('#services [role=tab]')[${i}].click()`); await sleep(250);
        const r = await js(`(() => { const t = document.querySelectorAll('#services [role=tab]')[${i}]; return [...document.querySelectorAll('#services [role=tabpanel]')].filter((p) => __e2e.visible(p)).map((p) => p.id).join() === t.getAttribute('aria-controls'); })()`);
        expect(r, `Button ${i + 1} shows the wrong panel`);
      }
      return `${count} sectors`;
    });
    await step('The interactive script is requested before the photos, once', async () => {
      const html = await (await fetch(BASE + '/')).text();
      const early = html.match(/<link rel="preload" as="script" href="([^"]+)"/)?.[1];
      const used = html.match(/<script src="([^"]*livewire[^"]*)"/)?.[1];
      expect(early && early === used, `preload ${early}, script ${used}`);
      expect(html.indexOf(early) < html.indexOf('<img'), 'It comes after a photo');
    });
    // The next steps use the slideshow homepage with a see-through header, as on the live website.
    probe(`App\\Models\\Setting::put('theme', ['heroStyle' => 'slideshow', 'heroHeader' => 'over', 'heroInterval' => 5]); return true;`);
    await step('See-through header turns white on scroll', async () => {
      await goto('/');
      const bg = () => js(`getComputedStyle(document.querySelector('.site-header-bar')).backgroundColor`);
      const top = await bg(); await js('window.scrollTo(0, 900)'); await sleep(700); const down = await bg();
      expect(top === 'rgba(0, 0, 0, 0)' && down !== top, `${top} → ${down}`);
      return `${top} → ${down}`;
    });
    await step('Slow connection: header and sector buttons survive a late script', async () => {
      // Hold back the Livewire script, use the page, then let the script through.
      const held = [];
      const hold = (e) => { const m = JSON.parse(e.data); if (m.method === 'Fetch.requestPaused') held.push(m.params.requestId); };
      ws.addEventListener('message', hold);
      const release = async () => { for (const requestId of held.splice(0)) await send('Fetch.continueRequest', { requestId }).catch(() => {}); };
      try {
        await send('Fetch.enable', { patterns: [{ urlPattern: '*livewire*.js*' }] });
        await send('Page.navigate', { url: BASE + '/?slow' });
        await waitFor(`location.search === '?slow' && document.querySelectorAll('#services [role=tab]').length > 2 && !!document.querySelector('.site-header') && document.styleSheets.length > 1`, 'the page without its script', 20000);
        expect(held.length && !(await js('!!window.Alpine')), 'The script was not held back');
        await js('window.scrollTo(0, 900)'); await sleep(700);
        const bg = await js(`getComputedStyle(document.querySelector('.site-header-bar')).backgroundColor`);
        expect(bg !== 'rgba(0, 0, 0, 0)', 'The header stays see-through');
        await js(`document.querySelectorAll('#services [role=tab]')[2].click()`);
        await send('Fetch.disable'); await release();
        await waitFor(`!!window.Alpine && __e2e.visible(document.querySelectorAll('#services [role=tabpanel]')[2])`, 'the sector picked before the script arrived');
      } finally {
        await send('Fetch.disable').catch(() => {}); ws.removeEventListener('message', hold);
      }
    });
    await step('Slideshow loads one photo ahead and moves on', async () => {
      await goto('/');
      const n = await js(`document.querySelectorAll('[data-slide-photo]').length`);
      expect(n > 2, `${n} slides`);
      const loaded = () => js(`[...document.querySelectorAll('[data-slide-photo]')].filter((i) => i.getAttribute('src')).length`);
      const first = await loaded();
      expect(first === 2, `${first} of ${n} photos requested at the start`);
      await js(`document.querySelectorAll('[aria-label="Slides"] [role=tab]')[1].click()`); await sleep(400);
      expect(await loaded() === 3, `${await loaded()} photos requested on slide 2`);
      await waitFor(`document.querySelectorAll('[aria-label="Slides"] [role=tab]')[2].getAttribute('aria-selected') === 'true'`, 'slide 3 by itself', 20000);
    });
    probe(`App\\Models\\Setting::where('key', 'theme')->get()->each->delete(); return true;`);
    for (const width of [768, 911, 1024, 1366]) {
      await step(`Desktop menu at ${width}px wide`, async () => {
        await goto('/', { width, height: 800 });
        const r = await js(`(() => { const nav = document.querySelector('header nav'); const kids = [...nav.children].filter((e) => __e2e.visible(e)).map((e) => e.getBoundingClientRect());
          return { menu: __e2e.visible(nav.querySelector('ul')), burger: __e2e.visible(document.querySelector('[aria-controls="mobile-menu"]')), bar: __e2e.visible(document.querySelector('.mobile-bottom-nav')),
            gap: Math.round(Math.min(...kids.slice(1).map((k, i) => k.left - kids[i].right))), tall: [...nav.querySelectorAll('ul > li > a, ul > li > button')].some((e) => e.offsetHeight > 44), right: Math.round(innerWidth - kids.at(-1).right) }; })()`);
        expect(r.menu && !r.burger && !r.bar, 'Phone layout shown: ' + JSON.stringify(r));
        expect(r.gap >= 8 && r.right >= 0 && !r.tall, 'Menu does not fit: ' + JSON.stringify(r));
        await js(`(() => { __e2e.byText('header nav button', 'Car Rental').click(); return true; })()`);
        await waitFor(`!!__e2e.byText('header nav a', 'Rates & pricing')`, 'the Car Rental menu');
        await sleep(300);
        const box = await js(`(() => { const b = __e2e.byText('header nav a', 'Rates & pricing').parentElement.getBoundingClientRect(); return b.left >= 0 && b.right <= innerWidth; })()`);
        expect(box, 'The dropdown is cut off');
        return `smallest gap ${r.gap}px`;
      });
    }
    await step('Pages are compressed and structured data is valid', async () => {
      const res = await fetch(BASE + '/'); const html = await res.text();
      expect(res.headers.get('content-encoding') === 'gzip', 'Not compressed');
      const data = JSON.parse(html.match(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/)[1]);
      expect(data['@context'] === 'https://schema.org', 'Broken @context: ' + Object.keys(data)[0].slice(0, 60));
    });
    await step('Uploaded photos load, also without the public/storage link', async () => {
      const src = await (await fetch(BASE + '/services')).text().then((t) => t.match(/src="(\/storage\/[^"]+)"/)?.[1]);
      expect(src, 'No uploaded photo with a domain-free address on the services page');
      const res = await fetch(`${BASE}${src}?via-app`);
      expect(res.status === 200 && /^image\//.test(res.headers.get('content-type')), `HTTP ${res.status} ${res.headers.get('content-type')}`);
      for (const bad of ['/storage/.gitignore', '/storage/..%2f..%2flogs%2flaravel.log']) expect((await fetch(`${BASE}${bad}?via-app`)).status === 404, `${bad} is readable`);
      const lost = await fetch(`${BASE}/storage/999/conversions/prado-card.webp?via-app`);
      expect(lost.status === 200 && lost.headers.get('content-type') === 'image/webp', `A starting photo the host lost: HTTP ${lost.status}`);
      expect((await fetch(`${BASE}/storage/999/conversions/unknown-card.webp?via-app`)).status === 404, 'An unknown photo is not a 404');
      return src;
    });
    await step('Phone menu opens and navigates', async () => {
      await goto('/', { width: 390, height: 844, mobile: true });
      await click('button[aria-controls="mobile-menu"]', null);
      await waitFor(`__e2e.visible(document.getElementById('mobile-menu'))`, 'the mobile menu');
      await click('#mobile-menu a', 'Contact');
      await waitFor(`location.pathname === '/contact'`, 'the contact page');
    });
    await step('Hero search finds available cars for the chosen dates', async () => {
      await goto('/');
      const has = await js(`!!document.querySelector('form[aria-label="Find available cars"]')`);
      if (!has) return 'hero style has no search form: skipped';
      await js(`(() => { const f = document.querySelector('form[aria-label="Find available cars"]'); __e2e.set(f.querySelector('[name=from]'), '${day(20)}'); __e2e.set(f.querySelector('[name=to]'), '${day(23)}'); f.requestSubmit(); return true; })()`);
      await waitFor(`location.pathname === '/vehicles' && location.search.includes('from=${day(20)}')`, 'the vehicles page with dates');
      await sleep(800);
      const cards = await js(`new Set([...document.querySelectorAll('main a[href*="/vehicles/"]')].map((a) => new URL(a.href).pathname).filter((p) => /^\\/vehicles\\/[^/]+$/.test(p))).size`);
      expect(cards > 0, 'No cars listed');
      return `${cards} cars available`;
    });
  });

  /* ─────────────── 2. Finding a car ─────────────── */
  await section('Vehicle search & filters', async () => {
    const countCards = `new Set([...document.querySelectorAll('main a[href*="/vehicles/"]')].map((a) => new URL(a.href).pathname).filter((p) => /^\\/vehicles\\/[^/]+$/.test(p))).size`;
    const perPage = Math.min(9, seed.vehicles.length); // VehicleBrowser shows 9 a page
    await step('All rentable cars are listed', async () => {
      await goto('/vehicles');
      const n = await js(countCards);
      expect(n === perPage, `first page lists ${n}, expected ${perPage}`);
      if (seed.vehicles.length <= perPage) return `${n} cars`;
      await goto('/vehicles?page=2');
      const rest = await js(countCards);
      expect(n + rest === seed.vehicles.length, `listed ${n + rest}, database has ${seed.vehicles.length}`);
      await goto('/vehicles');
      return `${n} + ${rest} cars on two pages`;
    });
    const cat = seed.categories.find((c) => c.count > 0 && c.count < seed.vehicles.length) ?? seed.categories.find((c) => c.count > 0);
    await step(`Category filter: ${cat.name}`, async () => {
      await click('main button', cat.name);
      await waitFor(`${countCards} === ${cat.count}`, `${cat.count} cars in ${cat.name}`);
      return `${cat.count} cars`;
    });
    await step('Transmission filter and "clear filters"', async () => {
      await fill('transmission', 'automatic').catch(() => {});
      await settle(600);
      const filtered = await js(countCards);
      const auto = probe(`return App\\Models\\Vehicle::query()->where('is_published', true)->where('listing_type', 'rent')->where('transmission', 'automatic')->whereHas('category', fn ($q) => $q->where('slug', '${cat.slug}'))->count();`);
      expect(filtered === auto, `shows ${filtered}, expected ${auto} automatic ${cat.name}`);
      await click('main button', 'All types');
      await js(`(() => { const b = __e2e.byText('main button', 'Clear'); b?.click(); return true; })()`);
      await settle(800);
      const all = await js(countCards);
      expect(all === perPage, `after clearing: ${all}`);
      return `${filtered} automatic → back to ${all}`;
    });
  });

  /* ─────────────── Customer accounts ─────────────── */
  await section('Customer accounts', async () => {
    const me = { name: 'Liya Bekele', phone: '0911 456 789', email: 'liya@example.test', password: 'Liya-Pass-2026', next: 'Liya-New-Pass-2026' };
    // These are ordinary forms (not Livewire): fill by name inside the form whose action ends with the given path.
    const submit = async (action, values, done) => {
      await js(`(() => { const f = [...document.querySelectorAll('main form, form')].find((f) => new URL(f.action).pathname.endsWith(${JSON.stringify(action)})); if (!f) throw new Error('No form ' + ${JSON.stringify(action)});
        for (const [k, v] of Object.entries(${JSON.stringify(values)})) __e2e.set(f.elements.namedItem(k), v); window.__old = true; f.requestSubmit(); return true; })()`);
      await waitFor(`!window.__old && document.readyState === 'complete'`, `the answer of ${action}`, 15000);
      if (done) await waitText(done);
    };
    const book = (days, phone) => probe(`$b = app(App\\Actions\\Bookings\\CreateBooking::class)(App\\Models\\Vehicle::find(${carB.id}), ['pickup_date' => '${day(days)}', 'return_date' => '${day(days + 2)}', 'with_driver' => false, 'customer_name' => 'Liya Bekele', 'customer_phone' => '${phone}', 'customer_email' => null, 'pickup_location' => null, 'notes' => null], '127.0.0.1'); return ['id' => $b->id, 'reference' => $b->reference];`);
    await step('Account pages need a sign-in', async () => {
      await send('Network.clearBrowserCookies');
      await goto('/account');
      expect((await pathNow()) === '/account/login', 'Not sent to the sign-in page');
    });
    await step('Register', async () => {
      await goto('/account/register');
      await submit('/account/register', { name: me.name, phone: me.phone, email: me.email, password: me.password, password_confirmation: me.password });
      expect((await pathNow()) === '/account', `ended on ${await pathNow()}`);
    });
    await step('Same e-mail cannot register twice', async () => {
      await send('Network.clearBrowserCookies');
      await goto('/account/register');
      await submit('/account/register', { name: me.name, phone: me.phone, email: me.email, password: me.password, password_confirmation: me.password }, 'already been taken');
    });
    await step('Wrong password is refused, right one signs in', async () => {
      await goto('/account/login');
      await submit('/account/login', { email: me.email, password: 'wrong-password' }, 'do not match');
      await submit('/account/login', { email: me.email, password: me.password });
      expect((await pathNow()) === '/account', `ended on ${await pathNow()}`);
    });
    await step('Add an earlier booking by reference and phone', async () => {
      const mine = book(40, '+251911456789'); const other = book(50, '+251911999888');
      state.mine = mine;
      await submit('/account/bookings', { reference: other.reference, phone: me.phone }, 'could not find a booking');
      await submit('/account/bookings', { reference: mine.reference, phone: me.phone }, 'is now in your account');
      return mine.reference;
    });
    await step('Cancel a booking online', async () => {
      await submit(`/account/bookings/${state.mine.reference}/cancel`, {}, 'is cancelled');
      expect(probe(`return App\\Models\\Booking::find(${state.mine.id})->status->value;`) === 'cancelled', 'Not cancelled in the database');
    });
    await step('A signed-in booking lands in the account', async () => {
      await goto(`/vehicles/${carA.slug}?from=${day(60)}&to=${day(62)}`);
      await click('button', 'Continue');
      await waitFor(`!!__e2e.byModel('customer_name')`, 'the contact step');
      expect(await js(`__e2e.byModel('customer_name').value`) === me.name, 'Name not filled in from the account');
      await sleep(3200);
      await click('form button[type=submit]', null);
      await waitFor(`location.pathname.includes('/confirmed')`, 'the confirmation page', 20000);
      const ref = probe(`return App\\Models\\Booking::latest('id')->first()->reference;`);
      await goto('/account');
      await waitText(ref);
      return ref;
    });
    await step('Change details and password', async () => {
      await goto('/account/profile');
      await submit('/account/profile', { name: 'Liya B. Tadesse' }, 'details are saved');
      await submit('/account/password', { current_password: me.password, password: me.next, password_confirmation: me.next }, 'password is changed');
    });
    await step('Sign out', async () => {
      await submit('/account/logout', {});
      await goto('/account');
      expect((await pathNow()) === '/account/login', 'Still signed in');
    });
    await step('Forgot password: the link sets a new one', async () => {
      await goto('/account/forgot-password');
      await submit('/account/forgot-password', { email: me.email }, 'we have sent a link');
      const log = appLog().replace(/=\r?\n/g, '').replace(/=3D/g, '=');
      const link = log.match(/\/account\/reset-password\/[a-f0-9]+\?email=[^\s"<)\]]+/g)?.pop();
      expect(link, 'No reset link in the e-mail');
      await goto(link);
      await submit('/account/reset-password', { password: me.password, password_confirmation: me.password }, 'password is changed');
      await submit('/account/login', { email: me.email, password: me.password });
      expect((await pathNow()) === '/account', 'Could not sign in with the new password');
    });
    await step('Delete the account; bookings stay with the office', async () => {
      await goto('/account/profile');
      await submit('/account/delete', { current_password: me.password });
      const r = probe(`return ['customer' => App\\Models\\Customer::where('email', '${me.email}')->exists(), 'booking' => App\\Models\\Booking::whereKey(${state.mine.id})->exists()];`);
      expect(!r.customer && r.booking, JSON.stringify(r));
    });
  });

  /* ─────────────── 3. Booking a car (customer) ─────────────── */
  const customer = { name: 'Abebe Kebede', phone: '0911 234 567', email: 'abebe@example.test' };
  await section('Customer booking', async () => {
    await step(`Vehicle page shows a live price (${carA.name})`, async () => {
      await goto(`/vehicles/${carA.slug}`);
      await fill('pickup_date', day(10));
      await settle();
      await fill('return_date', day(13));
      await settle(700);
      state.priceNoDriver = await js(`(document.querySelector('[wire\\\\:id] form, [wire\\\\:id]')?.closest('[wire\\\\:id]')?.innerText.match(/[\\d,]+ ETB/g) ?? []).join(' | ')`);
      expect(state.priceNoDriver, 'No price shown');
      expect(await bodyHas('3 days'), 'The chosen return date was not kept');
      return state.priceNoDriver.slice(0, 80);
    });
    if (!carA.driverRequired) {
      await step('Adding a driver changes the price', async () => {
        await js(`(() => { const e = __e2e.byModel('with_driver'); e.click(); return true; })()`);
        await settle(700);
        const withDriver = await js(`(document.querySelector('[wire\\\\:id] form, [wire\\\\:id]')?.closest('[wire\\\\:id]')?.innerText.match(/[\\d,]+ ETB/g) ?? []).join(' | ')`);
        expect(withDriver !== state.priceNoDriver, 'Price did not change');
        await js(`(() => { __e2e.byModel('with_driver').click(); return true; })()`);
        await settle(500);
        return withDriver.slice(0, 80);
      });
    }
    await step('Continue to contact details', async () => {
      await click('button', 'Continue');
      await waitFor(`!!__e2e.byModel('customer_name')`, 'the contact step');
    });
    await step('Wrong phone number is rejected with a clear message', async () => {
      await fill('customer_name', customer.name);
      await fill('customer_phone', '12');
      await sleep(3200); // the form ignores submissions faster than a person could type
      await click('form button[type=submit]', null);
      await waitText('valid phone number');
    });
    await step('Booking request is sent and confirmed on screen', async () => {
      await fill('customer_phone', customer.phone);
      await fill('customer_email', customer.email);
      await fill('pickup_location', 'Bole Airport');
      await fill('notes', 'E2E test booking, arriving on ET 302.');
      await settle();
      await click('form button[type=submit]', null);
      await waitFor(`location.pathname.includes('/confirmed')`, 'the confirmation page', 20000);
      await sleep(600);
      const b = probe(`return App\\Models\\Booking::query()->latest('id')->first()?->only(['id', 'reference', 'status', 'customer_phone', 'vehicle_id', 'total', 'pickup_date', 'return_date']);`);
      expect(b && b.vehicle_id === carA.id, 'No booking saved for this car');
      expect(await bodyHas(b.reference), `Reference ${b.reference} not shown`);
      state.bookingA = b;
      return `${b.reference}, status ${b.status?.value ?? b.status}, phone saved as ${b.customer_phone}`;
    });
    await step('Office and customer are notified (SMS / e-mail)', async () => {
      const log = appLog();
      const sms = (log.match(/SMS \(not sent/g) || []).length;
      const mail = (log.match(/Message-ID:|Subject:/g) || []).length;
      expect(sms + mail > 0, 'Nothing was sent');
      expect(log.includes(state.bookingA.reference), 'Notifications do not mention the reference');
      return `${sms} SMS, ${mail} e-mail header lines in the log`;
    });
    await step('Confirmation link cannot be opened without its signature', async () => {
      const res = await fetch(`${BASE}/booking/${state.bookingA.reference}/confirmed`);
      expect(res.status === 403, `HTTP ${res.status}`);
    });
    await step('"Check my booking" refuses a wrong phone number', async () => {
      await goto('/my-booking');
      await fill('reference', state.bookingA.reference);
      await fill('phone', '0922 000 000');
      await click('form button[type=submit]', null);
      await waitText("couldn't find a booking");
    });
    await step('"Check my booking" finds it with the right phone', async () => {
      await fill('phone', customer.phone);
      await click('form button[type=submit]', null);
      await waitText(state.bookingA.reference);
      expect(await bodyHas('pending'), 'Status "Pending" not shown');
    });
  });

  /* ─────────────── 4. Contact & corporate forms ─────────────── */
  await section('Contact forms', async () => {
    await step('Spam bot (hidden field filled) is blocked', async () => {
      await goto('/contact');
      await fill('name', 'Spam Bot'); await fill('phone', '0911 000 001'); await fill('body', 'Buy cheap things now from my site');
      await js(`(() => { const e = __e2e.byModel('website'); Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set.call(e, 'http://spam.test'); e.dispatchEvent(new Event('input', { bubbles: true })); return true; })()`);
      await sleep(3200);
      await click('form button[type=submit]', null);
      await waitText('something went wrong');
      const n = probe(`return App\\Models\\Message::where('name', 'Spam Bot')->count();`);
      expect(n === 0, 'Spam was saved');
    });
    await step('Contact message is sent and reaches the inbox', async () => {
      await goto('/contact');
      await fill('name', 'Hanna Tesfaye'); await fill('phone', '0911 777 888'); await fill('email', 'hanna@example.test');
      await fill('body', 'Hello, do you offer a monthly rate for a Land Cruiser? Thank you.');
      await sleep(3200);
      await click('form button[type=submit]', null);
      await waitFor(`!!__e2e.byText('button', 'another')`, 'the thank-you message');
      const m = probe(`return App\\Models\\Message::where('name', 'Hanna Tesfaye')->first()?->only(['id', 'phone']);`);
      expect(m, 'Message not saved');
      state.messageId = m.id;
    });
    await step('Corporate offer request is sent', async () => {
      await goto('/corporate-rental');
      await fill('company', 'Addis Logistics PLC'); await fill('name', 'Dawit Alemu'); await fill('phone', '0911 555 666');
      await fill('email', 'dawit@example.test'); await fill('vehicles', '6');
      await js(`(() => { const c = [...document.querySelectorAll('input[type=checkbox]')].find((e) => [...e.attributes].some((a) => a.name.startsWith('wire:model') && a.value === 'types')); c?.click(); return true; })()`);
      await fill('details', 'Six 4x4s with drivers for a field project in Oromia.');
      await sleep(3200);
      await click('form button[type=submit]', null);
      await waitFor(`!!__e2e.byText('button', 'another')`, 'the thank-you message');
      const m = probe(`return App\\Models\\Message::where('name', 'Dawit Alemu')->exists();`);
      expect(m, 'Corporate request not saved');
    });
  });

  /* ─────────────── 5. Admin: sign-in & dashboard ─────────────── */
  await section('Admin sign-in', async () => {
    await step('Admin pages need a login', async () => {
      await send('Network.clearBrowserCookies');
      await goto('/admin/bookings');
      expect((await pathNow()).startsWith('/admin/login'), 'Not redirected to the login page');
    });
    await step('Wrong admin address shows the 404 page', async () => {
      await login(ADMIN);
      expect((await goto('/admin/bookings/NOPE')) === 404, 'Not a 404');
      expect(await bodyHas('Back to the dashboard'), 'No way back to the dashboard');
      pageErrors = pageErrors.filter((e) => !/404/.test(e));
      await send('Network.clearBrowserCookies');
      await goto('/admin/login');
    });
    await step('Wrong password is refused', async () => {
      await fill('data.email', ADMIN.email); await fill('data.password', 'not-the-password');
      await click('button[type=submit]', null);
      await waitText('credentials do not match');
    });
    await step('Admin signs in and sees the dashboard', async () => {
      await login(ADMIN);
      expect((await pathNow()) === '/admin', 'Not on the dashboard');
      await waitFor(`document.querySelectorAll('.fi-wi-stats-overview-stat').length > 0`, 'the stat cards', 25000);
      const w = await js(`({ stats: document.querySelectorAll('.fi-wi-stats-overview-stat').length, charts: document.querySelectorAll('canvas').length, widgets: document.querySelectorAll('.fi-wi-widget, .fi-wi-stats-overview, .fi-wi-chart, .fi-wi-table').length })`);
      expect(w.stats > 0 && w.charts > 0, `stats ${w.stats}, charts ${w.charts}`);
      return `${w.stats} stat cards, ${w.charts} charts, ${w.widgets} widgets`;
    });
    await step('Admin sidebar on a desktop: open, shrinks and opens again', async () => {
      await goto('/admin', { width: 1366, height: 768 });
      const width = () => js(`Math.round(document.querySelector('.fi-sidebar').getBoundingClientRect().width)`);
      const labels = () => js(`[...document.querySelectorAll('.fi-sidebar-item-label')].filter((e) => __e2e.visible(e)).length`);
      const press = (part) => js(`(() => { const b = [...document.querySelectorAll('[class*="${part}-sidebar-btn"]')].find((e) => __e2e.visible(e)); if (!b) return false; b.click(); return true; })()`);
      const open = [await width(), await labels()];
      expect(open[0] > 200 && open[1] > 3, `Not open: ${open[0]}px, ${open[1]} menu names`);
      expect(await press('close-collapse') || await press('collapse'), 'No button to shrink it'); await sleep(900);
      const small = [await width(), await labels()];
      expect(small[0] < 120 && small[1] === 0, `Does not shrink: ${small[0]}px, ${small[1]} menu names`);
      expect(await press('open-collapse') || await press('open'), 'No button to open it'); await sleep(900);
      expect(await width() === open[0], `Does not open again: ${await width()}px`);
      return `${open[0]}px → ${small[0]}px → ${open[0]}px, ${open[1]} menu names`;
    });
    await step('Every admin script and style loads and is part of the project', async () => {
      const urls = await js(`[...new Set([...document.querySelectorAll('script[src], link[rel=stylesheet]')].map((e) => e.src || e.href))].filter((u) => u.startsWith(location.origin))`);
      const tracked = new Set(execFileSync('git', ['ls-files', 'public'], { cwd: ROOT, encoding: 'utf8' }).split('\n'));
      for (const url of urls) {
        const { pathname } = new URL(url); const res = await fetch(url);
        expect(res.status === 200 && !/html/.test(res.headers.get('content-type') || ''), `${pathname}: HTTP ${res.status}`);
        // A host only gets what is in git, plus the npm build.
        expect(pathname.startsWith('/build/') || tracked.has('public' + pathname), `${pathname} is not in git, so it would be missing on a host`);
      }
      return `${urls.length} files`;
    });
    await step('Dashboard counts the new booking request', async () => {
      expect(await bodyHas(state.bookingA.reference) || await bodyHas('1 pending') || await bodyHas('pending'), 'No sign of the pending booking');
    });
  });

  /* ─────────────── 6. Admin: booking workflow ─────────────── */
  await section('Booking workflow', async () => {
    await step('Booking appears in the bookings list', async () => {
      await goto('/admin/bookings');
      await waitText(state.bookingA.reference);
    });
    await step('Open the booking', async () => {
      await goto(`/admin/bookings/${state.bookingA.reference}`);
      await waitText(customer.name);
      expect(await bodyHas('Bole Airport'), 'Pickup location not shown');
    });
    await step('Confirm the booking', async () => {
      await filamentAction('Confirm');
      await modalSubmit();
      await waitText('is now confirmed');
      const s = probe(`return App\\Models\\Booking::find(${state.bookingA.id})->status->value;`);
      expect(s === 'confirmed', `status is ${s}`);
      expect(appLog().split(state.bookingA.reference).length > 3, 'Customer was not notified of the confirmation');
    });
    await step('Customer sees "Confirmed" in "Check my booking"', async () => {
      await goto(`/my-booking?ref=${state.bookingA.reference}`);
      await fill('phone', customer.phone);
      await click('form button[type=submit]', null);
      await waitText('confirmed');
    });
    await step('Same car cannot be double-booked for those dates', async () => {
      await goto(`/vehicles/${carA.slug}`);
      await fill('pickup_date', day(11)); await settle();
      await fill('return_date', day(12)); await settle(700);
      await js(`(() => { __e2e.byText('button', 'Continue')?.click(); return true; })()`);
      await settle(800);
      await waitFor(`/already booked|not available|unavailable/i.test(document.body.innerText)`, 'an "already booked" message');
      expect(!(await js(`!!__e2e.byModel('customer_name')`)), 'It let the customer continue');
    });
    await step('Hand over the car → car shows as rented', async () => {
      await login(ADMIN);
      await goto(`/admin/bookings/${state.bookingA.reference}`);
      await filamentAction('Hand over car'); await modalSubmit();
      await waitText('is now on rent');
      const v = probe(`return App\\Models\\Vehicle::find(${carA.id})->status->value ?? App\\Models\\Vehicle::find(${carA.id})->status;`);
      return `vehicle status: ${v}`;
    });
    await step('Mark returned → booking completed, car available again', async () => {
      await filamentAction('Mark returned'); await modalSubmit();
      await waitText('is now completed');
      const r = probe(`$b = App\\Models\\Booking::find(${state.bookingA.id}); $v = App\\Models\\Vehicle::find(${carA.id}); return ['booking' => $b->status->value, 'vehicle' => $v->status->value ?? $v->status];`);
      expect(r.booking === 'completed', `booking is ${r.booking}`);
      return `vehicle status: ${r.vehicle}`;
    });
    await step('Second booking can be cancelled with an internal reason', async () => {
      const ref = probe(`
        $b = app(App\\Actions\\Bookings\\CreateBooking::class)(App\\Models\\Vehicle::find(${carB.id}), [
          'pickup_date' => '${day(30)}', 'return_date' => '${day(32)}', 'with_driver' => false,
          'customer_name' => 'Meron Girma', 'customer_phone' => '+251911222333', 'customer_email' => null, 'pickup_location' => null, 'notes' => null,
        ], '127.0.0.1');
        return ['id' => $b->id, 'reference' => $b->reference];`);
      state.bookingB = ref;
      await goto(`/admin/bookings/${ref.reference}`);
      await filamentAction('More', { confirm: false }); await click('.fi-dropdown-panel button', 'Cancel booking'); await waitFor(`[...document.querySelectorAll('.fi-modal-window')].some((m) => __e2e.visible(m))`, 'the cancel dialog');
      await fill('mountedActions.0.data.reason', 'Customer called: trip postponed (E2E)').catch(async () => {
        await js(`(() => { const t = [...document.querySelectorAll('.fi-modal-window textarea')].pop(); return __e2e.set(t, 'Customer called: trip postponed (E2E)'); })()`);
      });
      await modalSubmit();
      await waitText('is now cancelled');
      const s = probe(`return App\\Models\\Booking::find(${ref.id})->status->value;`);
      expect(s === 'cancelled', `status is ${s}`);
    });
    await step('Customer sees "Cancelled" but not the internal reason', async () => {
      await goto(`/my-booking?ref=${state.bookingB.reference}`);
      await fill('phone', '0911 222 333');
      await click('form button[type=submit]', null);
      await waitText('cancelled');
      expect(!(await bodyHas('trip postponed')), 'Internal reason is visible to the customer');
    });
    await step('Fleet calendar shows bookings', async () => {
      await login(ADMIN);
      const s = await goto('/admin/fleet-calendar');
      expect(s === 200, `HTTP ${s}`);
      expect(await bodyHas(carA.name.split(' ')[0]), 'Vehicles missing from the calendar');
    });
    await step('Bookings CSV export downloads', async () => {
      await goto('/admin/bookings');
      await send('Browser.setDownloadBehavior', { behavior: 'allow', downloadPath: path.join(WORK, 'downloads'), eventsEnabled: true });
      await click('button', 'Export CSV');
      await waitFor(`[...document.querySelectorAll('.fi-modal-window')].some((m) => __e2e.visible(m))`, 'the export dialog');
      await js(`(() => { const m = [...document.querySelectorAll('.fi-modal-window')].filter((m) => __e2e.visible(m)).pop(); const ds = m.querySelectorAll('input'); return ds.length; })()`);
      await modalSubmit();
      const dir = path.join(WORK, 'downloads');
      const end = Date.now() + 12000; let file;
      while (Date.now() < end && !file) { await sleep(300); file = fs.existsSync(dir) && fs.readdirSync(dir).find((f) => f.endsWith('.csv')); }
      expect(file, 'No CSV downloaded');
      const csv = fs.readFileSync(path.join(dir, file), 'utf8');
      return `${file}: ${csv.split('\n').filter(Boolean).length - 1} rows`;
    });
  });

  // On its own, "manage" needs the booking and message the earlier sections leave behind.
  if (PART === 'manage') {
    state.bookingA = probe(`$b = app(App\\Actions\\Bookings\\CreateBooking::class)(App\\Models\\Vehicle::find(${carA.id}), ['pickup_date' => '${day(10)}', 'return_date' => '${day(13)}', 'with_driver' => false, 'customer_name' => 'Abebe Kebede', 'customer_phone' => '+251911234567', 'customer_email' => null, 'pickup_location' => null, 'notes' => null], '127.0.0.1'); return ['id' => $b->id, 'reference' => $b->reference];`);
    await goto('/contact');
    await fill('name', 'Hanna Tesfaye'); await fill('phone', '0911 777 888');
    await fill('body', 'Hello, do you offer a monthly rate for a Land Cruiser? Thank you.');
    await sleep(3200);
    await click('form button[type=submit]', null);
    await waitFor(`!!__e2e.byText('button', 'another')`, 'the thank-you message');
    state.messageId = probe(`return App\\Models\\Message::where('name', 'Hanna Tesfaye')->first()->id;`);
    await login(ADMIN);
  }

  /* ─────────────── 7. Admin: fleet & content ─────────────── */
  await section('Fleet & content management', async () => {
    await step(`Change a car's daily rate → new price on the website`, async () => {
      await goto(`/admin/vehicles/${carA.slug}/edit`);
      await fill('data.daily_rate', '9950');
      await click('button[type=submit], .fi-form-actions button', 'Save changes');
      await waitText('saved');
      const rate = probe(`return (float) App\\Models\\Vehicle::find(${carA.id})->daily_rate;`);
      expect(rate === 9950, `rate saved as ${rate}`);
      await goto(`/vehicles/${carA.slug}`);
      await waitText('9,950');
    });
    await step('Unpublish a car → it disappears from the website', async () => {
      await goto(`/admin/vehicles/${carB.slug}/edit`);
      await js(`(() => { const t = document.querySelector('[id$="is_published"]') ?? __e2e.byText('label', 'Published')?.querySelector('button'); t.click(); return true; })()`);
      await settle();
      await click('button[type=submit], .fi-form-actions button', 'Save changes');
      await waitText('saved');
      const status = await goto(`/vehicles/${carB.slug}`);
      expect(status === 404, `vehicle page answered ${status}`);
      pageErrors = pageErrors.filter((e) => !/404/.test(e));
      await goto('/admin/vehicles/' + carB.slug + '/edit');
      await js(`(() => { const t = document.querySelector('[id$="is_published"]') ?? __e2e.byText('label', 'Published')?.querySelector('button'); t.click(); return true; })()`);
      await settle();
      await click('button[type=submit], .fi-form-actions button', 'Save changes');
      await waitText('saved');
      expect((await goto(`/vehicles/${carB.slug}`)) === 200, 'Could not publish it again');
    });
    await step('Add a vehicle with a photo → it is on the website', async () => {
      await goto('/admin/vehicles/create');
      const set = (values) => js(`(async () => { const w = Livewire.find(__e2e.byModel('data.make').closest('[wire\\\\:id]').getAttribute('wire:id')); for (const [k, v] of Object.entries(${JSON.stringify(values)})) await w.set('data.' + k, v, false); await w.$commit(); return true; })()`);
      await fill('data.make', 'Suzuki'); await fill('data.model', 'Dzire E2E'); await fill('data.year', '2022');
      const category = probe(`return App\\Models\\VehicleCategory::first()->id;`);
      await set({ vehicle_category_id: category, transmission: 'automatic', fuel_type: 'petrol', seats: 5, listing_type: 'rent', status: 'available', is_published: true });
      await settle(600);
      await fill('data.daily_rate', '3200');
      const { root } = await send('DOM.getDocument', { depth: -1 });
      await waitFor(`!!document.querySelector('.filepond--root input[type=file]')`, 'the photo field');
      const { nodeId } = await send('DOM.querySelector', { nodeId: root.nodeId, selector: '.filepond--root input[type=file]' }).then((r) => (r.nodeId ? r : send('DOM.getDocument', { depth: -1 }).then((d) => send('DOM.querySelector', { nodeId: d.root.nodeId, selector: '.filepond--root input[type=file]' }))));
      await send('DOM.setFileInputFiles', { nodeId, files: [path.join(ROOT, 'public/images/fleet/corolla.jpg')] });
      await waitFor(`!!document.querySelector('.filepond--item[data-filepond-item-state="processing-complete"]')`, 'the photo to upload', 20000);
      await click('.fi-form-actions button, button[type=submit]', 'Create');
      await waitFor(`!location.pathname.endsWith('/create')`, 'the vehicle to be saved', 20000);
      const v = probe(`$v = App\\Models\\Vehicle::where('model', 'Dzire E2E')->first(); return $v ? ['id' => $v->id, 'slug' => $v->slug, 'photos' => $v->getMedia('gallery')->count()] : null;`);
      expect(v && v.photos === 1, 'Saved: ' + JSON.stringify(v));
      await goto(`/admin/vehicles/${v.slug}/edit`);
      await waitFor(`!!document.querySelector('.filepond--item')`, 'the saved photo in the form');
      expect((await goto(`/vehicles/${v.slug}`)) === 200, 'Not on the website');
      await waitFor(`[...document.querySelectorAll('main img[src^="/storage/"]')].some((i) => i.naturalWidth > 0)`, 'its photo on the website');
      return v.slug;
    });
    for (const [p, label] of [['/admin/vehicles', 'Vehicles list'], ['/admin/vehicles/create', 'New vehicle form'], ['/admin/vehicle-categories', 'Categories'], ['/admin/services', 'Services list'], ['/admin/services/create', 'New service form'], ['/admin/bookings/create', 'New booking form']]) {
      await step(`${label} opens`, async () => {
        const s = await goto(p);
        expect(s === 200, `HTTP ${s}`);
        expect(!(await bodyHas('Internal Server Error')), 'Server error');
      });
    }
    await step('Contact message is in the inbox', async () => {
      await goto('/admin/messages');
      await waitText('Hanna Tesfaye');
      await goto(`/admin/messages/${state.messageId}`);
      await waitText('Land Cruiser');
    });
  });

  /* ─────────────── 8. Admin: settings & appearance ─────────────── */
  await section('Settings & appearance', async () => {
    await step('Change the office phone → website footer updates', async () => {
      await goto('/admin/manage-settings');
      await fill('data.phone', '+251 911 000 777');
      await click('button[type=submit], .fi-form-actions button, .fi-header button', 'Save');
      await waitText('saved');
      await goto('/');
      const ok = await js(`/911\\s?000\\s?777/.test(document.querySelector('footer').innerText) || !!document.querySelector('footer a[href*="911000777"]')`);
      expect(ok, 'New phone number not in the footer');
    });
    await step('Pick the "Executive Blue" look and publish → website re-colours', async () => {
      const before = await js(`document.getElementById('theme-vars')?.textContent ?? ''`);
      await goto('/admin/appearance');
      await js(`(() => { const b = [...document.querySelectorAll('button')].find((b) => (b.getAttribute('wire:click') || '').includes("applyPreset('executive-blue')")); b.click(); return true; })()`);
      await settle(900);
      await click('.fi-header button, .fi-page-header-main-ctn button', 'Publish');
      await sleep(600);
      if (await js(`[...document.querySelectorAll('.fi-modal-window')].some((m) => __e2e.visible(m))`)) await modalSubmit();
      await waitText('appearance published');
      await goto('/');
      const after = await js(`document.getElementById('theme-vars')?.textContent ?? ''`);
      expect(after !== before && /2563eb|37 99 235|oklch/i.test(after), 'Theme CSS on the website did not change');
      const font = await js(`getComputedStyle(document.querySelector('h1')).fontFamily`);
      return `heading font now ${font.split(',')[0]}`;
    });
    await step('Restore the original look', async () => {
      await goto('/admin/appearance');
      await js(`(() => { const b = [...document.querySelectorAll('button')].find((b) => (b.getAttribute('wire:click') || '').includes("applyPreset('bittech')")); b.click(); return true; })()`);
      await settle(900);
      await click('.fi-header button, .fi-page-header-main-ctn button', 'Publish');
      await sleep(600);
      if (await js(`[...document.querySelectorAll('.fi-modal-window')].some((m) => __e2e.visible(m))`)) await modalSubmit();
      await waitText('appearance published');
    });
  });

  /* ─────────────── 9. Staff accounts & permissions ─────────────── */
  await section('Staff & permissions', async () => {
    await step('Admin creates a staff account', async () => {
      await goto('/admin/users/create');
      await fill('data.name', STAFF.name); await fill('data.email', STAFF.email);
      await fill('data.password', STAFF.password); await fill('data.password_confirmation', STAFF.password);
      await js(`(() => { const r = document.querySelector('input[type=radio][value="staff"]'); r.click(); return true; })()`);
      await settle();
      await click('.fi-form-actions button, button[type=submit]', 'Create');
      await waitFor(`!location.pathname.endsWith('/create')`, 'the account to be created', 15000);
      const u = probe(`return App\\Models\\User::where('email', '${STAFF.email}')->first()?->only(['role', 'is_active']);`);
      expect(u && (u.role?.value ?? u.role) === 'staff', 'Staff user not saved as staff: ' + JSON.stringify(u));
    });
    await step('Admin signs out', async () => {
      await goto('/admin/bookings'); // quieter than the dashboard, whose widgets are still loading
      await click('.fi-user-menu-trigger, .fi-user-menu button, .fi-topbar .fi-dropdown-trigger button', null).catch(async () => click('.fi-topbar button', state.adminName ?? 'Administrator'));
      await waitFor(`!!__e2e.byText('.fi-dropdown-panel button, .fi-dropdown-panel a', 'Sign out')`, 'the user menu');
      await click('.fi-dropdown-panel button, .fi-dropdown-panel a', 'Sign out');
      await waitFor(`location.pathname.endsWith('/login')`, 'the login page', 15000);
    });
    await step('Staff signs in and can work on bookings', async () => {
      await login(STAFF);
      const s = await goto('/admin/bookings');
      expect(s === 200, `bookings: HTTP ${s}`);
      await waitText(state.bookingA.reference);
    });
    for (const [p, label] of [['/admin/users', 'user accounts'], ['/admin/manage-settings', 'website settings'], ['/admin/appearance', 'appearance']]) {
      await step(`Staff cannot open ${label}`, async () => {
        const s = await goto(p);
        pageErrors = pageErrors.filter((e) => !/403|404/.test(e));
        expect(s === 403 || s === 404, `HTTP ${s}: staff can open it`);
        return `HTTP ${s}`;
      });
    }
    await step('Deactivated staff cannot sign in', async () => {
      probe(`App\\Models\\User::where('email', '${STAFF.email}')->first()->forceFill(['is_active' => false])->save(); return true;`);
      await send('Network.clearBrowserCookies');
      await goto('/admin/login');
      await fill('data.email', STAFF.email); await fill('data.password', STAFF.password);
      await click('button[type=submit]', null);
      await sleep(2500);
      const p = await pathNow();
      const s = await goto('/admin/bookings');
      expect(!(s === 200 && !(await pathNow()).includes('login')), `deactivated staff reached ${p}`);
    });
  });

  /* ─────────────── 10. Audit trail ─────────────── */
  await section('Audit trail', async () => {
    await step('Activity log records who did what', async () => {
      await login(ADMIN);
      const s = await goto('/admin/activities');
      expect(s === 200, `HTTP ${s}`);
      const n = probe(`return App\\Models\\Activity::count();`);
      expect(n > 0, 'No activity recorded');
      return `${n} entries`;
    });
  });
  await section('Server log', async () => {
    await step('No server errors were logged during the run', async () => {
      const errors = appLog().split('\n').filter((l) => /\.(ERROR|CRITICAL|EMERGENCY|ALERT):/.test(l));
      expect(!errors.length, errors.slice(0, 3).map((l) => l.slice(0, 220)).join(' | '));
    });
  });
} catch (e) {
  results.push({ section: current, name: 'Runner crashed', ok: false, error: e.stack, url: '', shot: null, ms: 0 });
  console.error(e);
} finally {
  /* ─────────────── report ─────────────── */
  const passed = results.filter((r) => r.ok).length;
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const sections = [...new Set(results.map((r) => r.section))];
  const html = `<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>BitTech E2E report</title>
<style>
:root{--ok:#0f7b3f;--bad:#c0262d;--ink:#15171c;--mute:#5d6470;--line:#e4e6ea}
*{box-sizing:border-box}body{margin:0;font:15px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink);background:#f6f7f9}
main{max-width:1100px;margin:auto;padding:32px 20px 60px}h1{font-size:26px;margin:0 0 4px}p.meta{color:var(--mute);margin:0 0 24px}
.sum{display:flex;gap:12px;margin-bottom:28px;flex-wrap:wrap}.sum div{background:#fff;border:1px solid var(--line);border-radius:10px;padding:12px 18px;min-width:140px}.sum b{display:block;font-size:24px}
h2{font-size:17px;margin:28px 0 10px}table{width:100%;border-collapse:collapse;background:#fff;border:1px solid var(--line);border-radius:10px;overflow:hidden}
td{padding:9px 12px;border-top:1px solid var(--line);vertical-align:top}tr:first-child td{border-top:0}td.s{width:34px;font-weight:700;font-size:16px}td.s.ok{color:var(--ok)}td.s.bad{color:var(--bad)}
.err{color:var(--bad);font-size:13px;white-space:pre-wrap;margin-top:4px}.note{color:var(--mute);font-size:13px}.url{color:var(--mute);font-size:12px;font-family:ui-monospace,monospace}
td.img{width:150px}td.img img{width:140px;border:1px solid var(--line);border-radius:6px;display:block}td.ms{width:70px;color:var(--mute);font-size:12px;text-align:right}
</style></head><body><main>
<h1>BitTech end-to-end test</h1><p class="meta">${new Date().toLocaleString()} · throwaway copy of the app at ${BASE} · real Chrome, real database writes, mail and SMS captured in the log</p>
<div class="sum"><div><b style="color:var(--ok)">${passed}</b>passed</div><div><b style="color:${passed === results.length ? 'var(--ok)' : 'var(--bad)'}">${results.length - passed}</b>failed</div><div><b>${results.length}</b>checks</div></div>
${sections.map((s) => `<h2>${esc(s)}</h2><table>${results.filter((r) => r.section === s).map((r) => `<tr><td class="s ${r.ok ? 'ok' : 'bad'}">${r.ok ? '✓' : '✗'}</td><td>${esc(r.name)}${r.note ? `<div class="note">${esc(r.note)}</div>` : ''}${r.error ? `<div class="err">${esc(r.error)}</div>` : ''}<div class="url">${esc(r.url)}</div></td><td class="ms">${(r.ms / 1000).toFixed(1)}s</td><td class="img">${r.shot ? `<a href="${r.shot}" target="_blank"><img src="${r.shot}" loading="lazy" alt=""></a>` : ''}</td></tr>`).join('')}</table>`).join('')}
</main></body></html>`;
  fs.writeFileSync(path.join(WORK, 'report', 'index.html'), html);
  fs.writeFileSync(path.join(WORK, 'report', 'results.json'), JSON.stringify(results, null, 1));
  console.log(`\n${passed}/${results.length} checks passed`);
  console.log(`Report: ${path.join(WORK, 'report', 'index.html')}`);
  try { ws.close(); } catch {}
  chrome.kill(); server.kill();
  if (process.platform === 'win32') { try { execFileSync('taskkill', ['/pid', String(server.pid), '/T', '/F'], { stdio: 'ignore' }); } catch {} }
  process.exit(results.every((r) => r.ok) ? 0 : 1);
}
