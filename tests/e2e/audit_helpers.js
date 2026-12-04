/**
 * Shared helpers for browser-based QA of the Academics application.
 * These helpers drive a real Chromium browser through Playwright.
 */
const fs = require('fs');
const path = require('path');

const BASE = process.env.ACADEMICS_BASE || 'http://127.0.0.1:8090';
const SHOT_ROOT = path.resolve(process.cwd(), 'test-results/visual-audit');

function ensureDir(dir) {
  fs.mkdirSync(dir, { recursive: true });
  return dir;
}

function shotPath(role, page, viewport, extra = '') {
  const safe = (s) => String(s).replace(/[^a-z0-9_.-]+/gi, '_').replace(/^_+|_+$/g, '');
  const dir = ensureDir(path.join(SHOT_ROOT, safe(role), safe(page)));
  const name = `${safe(viewport)}${extra ? '_' + safe(extra) : ''}.png`;
  return path.join(dir, name);
}

/** Attach console, pageerror, failed-request and HTTP-error collectors. */
function attachDiagnostics(page) {
  const log = { consoleErrors: [], pageErrors: [], failedRequests: [], httpErrors: [] };
  page.on('console', (m) => {
    if (m.type() === 'error') log.consoleErrors.push(m.text());
  });
  page.on('pageerror', (e) => log.pageErrors.push(e.message));
  page.on('requestfailed', (r) => {
    log.failedRequests.push(`${r.method()} ${r.url()} :: ${r.failure()?.errorText || 'failed'}`);
  });
  page.on('response', (r) => {
    if (r.status() >= 400) log.httpErrors.push(`${r.status()} ${r.request().method()} ${r.url()}`);
  });
  page.diag = log;
  return log;
}

/** Reset the per-page diagnostic log (e.g. between role flows). */
function resetDiagnostics(page) {
  const log = page.diag;
  if (!log) return log;
  log.consoleErrors.length = 0;
  log.pageErrors.length = 0;
  log.failedRequests.length = 0;
  log.httpErrors.length = 0;
  return log;
}

async function login(page, email, password) {
  await page.goto(`${BASE}/auth/login.php`, { waitUntil: 'domcontentloaded' });
  const csrf = await page.locator('input[name="csrf_token"]').getAttribute('value');
  if (!csrf) throw new Error('Login CSRF token missing');
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', password);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(() => {}),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForLoadState('domcontentloaded');
  if (page.url().includes('/auth/login.php')) {
    throw new Error(`Login failed for ${email}: ${page.url()}`);
  }
  return page.url();
}

async function logout(page) {
  const link = page.locator('a[href*="logout"]').first();
  if (await link.count()) {
    await link.click({ noWaitAfter: true }).catch(() => {});
    await page.waitForLoadState('domcontentloaded').catch(() => {});
  }
}

/** Measure layout problems that are visible to a human at a given viewport. */
async function layoutAudit(page) {
  return page.evaluate(() => {
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const doc = document.documentElement;
    const overflowX = Math.max(0, doc.scrollWidth - vw);
    const offenders = [];
    for (const el of document.querySelectorAll('body *')) {
      const r = el.getBoundingClientRect();
      if (r.width === 0 && r.height === 0) continue;
      if (r.right > vw + 2 || r.left < -2) {
        const style = getComputedStyle(el);
        if (style.position === 'fixed' || style.visibility === 'hidden' || style.display === 'none') continue;
        offenders.push({
          tag: el.tagName.toLowerCase(),
          cls: (el.className && typeof el.className === 'string' ? el.className : '').slice(0, 90),
          left: Math.round(r.left), right: Math.round(r.right), width: Math.round(r.width),
        });
      }
    }
    const brokenImages = [...document.images]
      .filter((img) => !img.complete || img.naturalWidth === 0)
      .map((img) => img.currentSrc || img.src);
    const headings = [...document.querySelectorAll('h1,h2,h3')].map((h) => h.textContent.trim()).filter(Boolean);
    return { vw, vh, overflowX, offenders: offenders.slice(0, 12), offenderCount: offenders.length, brokenImages, headings: headings.slice(0, 8) };
  });
}

/** Scan rendered text for PHP/framework error signatures. */
async function errorTextScan(page) {
  const body = await page.locator('body').innerText().catch(() => '');
  const signatures = [
    'Fatal error', 'Parse error', 'Uncaught ', 'Warning:', 'Notice:', 'Deprecated:',
    'SQLSTATE[', 'Access denied for user', 'Database connection failed', 'Service Unavailable',
    'Call to undefined', 'Cannot redeclare', 'ArgumentCountError', 'TypeError',
  ];
  return signatures.filter((s) => body.includes(s));
}

async function visit(page, url, opts = {}) {
  const response = await page.goto(`${BASE}${url}`, { waitUntil: 'domcontentloaded', timeout: 30000 });
  await page.waitForTimeout(opts.settle ?? 250);
  return response ? response.status() : null;
}

async function screenshot(page, role, route, viewport, label = '', fullPage = false) {
  const file = shotPath(role, route, viewport, label);
  await page.screenshot({ path: file, fullPage });
  return file;
}

module.exports = {
  BASE, SHOT_ROOT, ensureDir, shotPath, attachDiagnostics, resetDiagnostics,
  login, logout, layoutAudit, errorTextScan, visit, screenshot,
};
