/**
 * Role and security browser audit: direct URL access, ID tampering,
 * cross-tenant reads and unauthorized AJAX writes.
 */
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const { BASE, SHOT_ROOT, login, attachDiagnostics } = require('./audit_helpers');

const ACCOUNTS = {
  super_admin: ['admin@edusphere.com', 'Admin@123'],
  school_admin: ['schooladmin@sch001.com', 'School@123'],
  admin: ['admin@sch001.com', 'Admin@123'],
  teacher: ['teacher@sch001.com', 'Teacher@123'],
  student: ['student@sch001.com', 'Student@123'],
  parent: ['parent@sch001.com', 'Parent@123'],
};

// Forbidden for these roles (super admin is platform-wide and allowed most).
const FORBIDDEN = {
  school_admin: ['/admin/schools.php', '/admin/subscriptions.php', '/super-admin/dashboard.php'],
  admin: ['/admin/schools.php', '/admin/subscriptions.php', '/super-admin/dashboard.php'],
  teacher: ['/admin/users.php', '/admin/schools.php', '/fees/invoices.php', '/students/create.php', '/super-admin/dashboard.php'],
  student: ['/admin/users.php', '/students/create.php', '/fees/invoices.php', '/attendance/mark.php', '/super-admin/dashboard.php', '/parent/dashboard.php'],
  parent: ['/admin/users.php', '/students/create.php', '/attendance/mark.php', '/grades/create.php', '/super-admin/dashboard.php', '/dashboard.php'],
};

const FOREIGN = [
  { path: '/students/show.php?id=3', marker: 'Second School Student' },
  { path: '/courses/show.php?id=2', marker: 'Second School Course' },
  { path: '/tasks/show.php?id=2', marker: 'Second School Task' },
  { path: '/tasks/show.php?id=3', marker: 'Second School Student' },
  { path: '/events/edit.php?id=2', marker: 'Second School Event' },
  { path: '/super-admin/school.php?id=2', marker: 'Second Test School' },
];

const results = [];
function rec(o) { results.push(o); }

async function inspect(page, role, pathname, category, expected) {
  resetDiag(page);
  let status = null;
  try {
    const r = await page.goto(`${BASE}${pathname}`, { waitUntil: 'domcontentloaded', timeout: 20000 });
    status = r ? r.status() : null;
    await page.waitForTimeout(150);
  } catch (e) {
    rec({ role, category, target: pathname, status, result: 'FAIL', detail: e.message.slice(0, 120) });
    return;
  }
  const body = await page.locator('body').innerText().catch(() => '');
  const url = page.url();
  const forbidden = /errors\/403\.php|Access denied|403 Forbidden/i.test(body + ' ' + url);
  const loginRedirect = /auth\/login\.php/.test(url);
  const foreignMarker = /Second School Student|Second School Course|Second School Task|Second School Event/.exec(body);
  const phpError = /Fatal error|Uncaught |SQLSTATE\[/.test(body);
  const ok = expected === 'denied' ? (forbidden || loginRedirect || status === 403) : !forbidden && !loginRedirect;
  const leaked = expected === 'denied' && foreignMarker;
  rec({
    role, category, target: pathname, status, url,
    result: ok && !leaked && !phpError ? 'PASS' : 'FAIL',
    detail: [
      !ok ? 'unexpected access' : '',
      leaked ? 'foreign tenant data leaked: ' + leaked[0] : '',
      phpError ? 'PHP error in body' : '',
    ].filter(Boolean).join('; '),
  });
}

function resetDiag(page) {
  if (page.diag) {
    for (const k of ['consoleErrors', 'pageErrors', 'failedRequests', 'httpErrors']) page.diag[k].length = 0;
  }
}

(async () => {
  fs.mkdirSync(SHOT_ROOT, { recursive: true });
  const browser = await chromium.launch({ headless: true });
  for (const [role, creds] of Object.entries(ACCOUNTS)) {
    const context = await browser.newContext();
    const page = await context.newPage();
    attachDiagnostics(page);
    await login(page, ...creds);
    for (const target of (FORBIDDEN[role] || [])) await inspect(page, role, target, 'forbidden-page', 'denied');
    if (role !== 'super_admin') {
      for (const target of FOREIGN) await inspect(page, role, target.path, 'foreign-record', 'denied');
    }
    // Unauthorized AJAX writes
    const csrf = await page.locator('meta[name="csrf-token"]').getAttribute('content').catch(() => null);
    if (role === 'parent' || role === 'student') {
      const resp = await page.request.post(`${BASE}/ajax/update_status.php`, {
        headers: { 'X-CSRF-Token': csrf || '' },
        data: { task_id: 1, status: 'Completed' },
      }).catch(() => null);
      rec({
        role, category: 'ajax-write', target: '/ajax/update_status.php task_id=1',
        status: resp?.status() ?? null,
        result: resp && [401, 403].includes(resp.status()) ? 'PASS' : 'FAIL',
        detail: 'expected 401/403',
      });
    }
    await context.close();
  }
  await browser.close();
  const out = path.join(SHOT_ROOT, 'security-results.json');
  fs.writeFileSync(out, JSON.stringify(results, null, 2));
  const fails = results.filter(r => r.result === 'FAIL');
  console.log(`Security checks: ${results.length} | PASS: ${results.length - fails.length} | FAIL: ${fails.length}`);
  for (const f of fails) console.log('FAIL', f.role, f.category, f.target, 'HTTP', f.status, f.detail);
})().catch(e => { console.error('FATAL', e); process.exit(1); });
