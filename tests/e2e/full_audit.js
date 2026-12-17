/**
 * Full browser audit driver: opens every discovered route for every role,
 * inspects layout at multiple viewports, captures screenshots, and records
 * console/network/PHP errors. Run with:
 *   ACADEMICS_BASE=http://127.0.0.1:8090 node tests/e2e/full_audit.js
 */
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const {
  BASE, SHOT_ROOT, login, attachDiagnostics, resetDiagnostics,
  layoutAudit, errorTextScan, visit, screenshot,
} = require('./audit_helpers');

const VIEWPORTS = [
  { name: 'desktop', width: 1440, height: 900 },
  { name: 'laptop', width: 1366, height: 768 },
  { name: 'tablet', width: 768, height: 1024 },
  { name: 'mobile', width: 390, height: 844 },
  { name: 'small-mobile', width: 360, height: 800 },
];
const PRIMARY = ['desktop', 'mobile'];

const COMMON = [
  '/dashboard.php', '/profile.php', '/search.php?q=Test',
  '/courses/index.php', '/courses/show.php?id=1',
  '/tasks/index.php', '/tasks/show.php?id=1',
  '/events/index.php', '/notes/index.php', '/leave/index.php',
  '/expenses/index.php', '/schedule/index.php', '/reports/index.php',
  '/messages/received.php', '/messages/sent.php', '/messages/chat.php',
  '/ajax/fetch_tasks.php', '/ajax/notifications.php?action=list',
];

const STAFF = [
  '/students/index.php', '/students/show.php?id=2', '/students/create.php',
  '/students/edit.php?id=2', '/attendance/index.php', '/attendance/mark.php',
  '/attendance/report.php', '/grades/index.php', '/grades/view.php?course_id=1',
  '/grades/create.php', '/grades/enter.php?assessment_id=1',
  '/staff/index.php', '/teachers/index.php', '/teachers/create.php',
  '/teachers/edit.php?id=5', '/courses/create.php', '/courses/edit.php?id=1',
  '/tasks/create.php', '/tasks/edit.php?id=1', '/events/create.php',
  '/events/edit.php?id=1', '/notes/create.php', '/leave/create.php',
  '/expenses/create.php', '/admin/messages.php',
];

const MGMT = [
  '/fees/invoices.php', '/fees/structures.php', '/fees/create.php',
  '/fees/pay.php?id=1', '/fees/report.php', '/admin/users.php',
  '/admin/create_user.php', '/admin/edit_user.php?id=5',
  '/admin/activity_log.php', '/admin/settings.php', '/admin/emergency_alert.php',
  '/schedule/create.php', '/reports/export_csv.php?type=students',
];

const SUPER = [
  '/super-admin/dashboard.php', '/admin/schools.php', '/admin/subscriptions.php',
  '/super-admin/school.php?id=1', '/school-admin/dashboard.php',
];

const SCHOOL_ADMIN = ['/school-admin/dashboard.php'];
const STUDENT = [
  '/attendance/my.php', '/grades/my.php', '/fees/my.php',
  '/students/show.php?id=2', '/reports/index.php?export=csv',
];
const PARENT = [
  '/parent/dashboard.php', '/parent/children.php', '/parent/attendance.php',
  '/parent/grades.php', '/parent/fees.php', '/parent/progress.php?student_id=2',
  '/parent/announcements.php', '/parents/dashboard.php', '/parents/children.php',
  '/parents/attendance.php', '/parents/grades.php', '/parents/fees.php',
  '/parents/progress.php?student_id=2',
];

const ROLES = [
  { role: 'public', credentials: null, routes: [
    '/index.php', '/contact.php', '/register.php', '/auth/login.php',
    '/auth/register.php', '/auth/forgot_password.php', '/auth/reset_password.php',
    '/public_events.php', '/public/index.php', '/public/school.php?code=SCH001',
    '/public/school_events.php?code=SCH001', '/errors/403.php', '/errors/404.php',
    '/errors/500.php',
  ] },
  { role: 'super_admin', credentials: ['admin@edusphere.com', 'Admin@123'], routes: [...COMMON, ...STAFF, ...MGMT, ...SUPER] },
  { role: 'school_admin', credentials: ['schooladmin@sch001.com', 'School@123'], routes: [...COMMON, ...STAFF, ...MGMT, ...SCHOOL_ADMIN] },
  { role: 'admin', credentials: ['admin@sch001.com', 'Admin@123'], routes: [...COMMON, ...STAFF, ...MGMT] },
  { role: 'teacher', credentials: ['teacher@sch001.com', 'Teacher@123'], routes: [...COMMON, ...STAFF] },
  { role: 'student', credentials: ['student@sch001.com', 'Student@123'], routes: [...COMMON, ...STUDENT] },
  { role: 'parent', credentials: ['parent@sch001.com', 'Parent@123'], routes: [...COMMON, ...PARENT] },
];

const reasons = [];
function record(o) { reasons.push(o); }

(async () => {
  fs.mkdirSync(SHOT_ROOT, { recursive: true });
  const browser = await chromium.launch({ headless: true });
  for (const config of ROLES) {
    const context = await browser.newContext({ viewport: VIEWPORTS[0], acceptDownloads: true });
    const page = await context.newPage();
    const diag = attachDiagnostics(page);
    let downloads = 0;
    page.on('download', () => { downloads++; });
    if (config.credentials) {
      try {
        await login(page, ...config.credentials);
      } catch (e) {
        record({ role: config.role, route: 'LOGIN', result: 'FAIL', detail: e.message });
        await context.close();
        continue;
      }
    }
    for (const route of config.routes) {
      for (const vp of VIEWPORTS) {
        await page.setViewportSize({ width: vp.width, height: vp.height });
        resetDiagnostics(page);
        let status = null;
        let err = null;
        const beforeDownloads = downloads;
        try {
          status = await visit(page, route, { settle: 180 });
        } catch (e) {
          err = e.message;
        }
        // File-download responses abort page navigation in Chromium; that is
        // a successful export, not a page failure.
        if (err && downloads > beforeDownloads) { err = null; status = 200; }
        const layout = err ? null : await layoutAudit(page);
        const phpErrors = err ? [] : await errorTextScan(page);
        const finalUrl = page.url();
        const loginRedirect = !!config.credentials && /auth\/login\.php/.test(finalUrl) && !route.startsWith('/auth/');
        const problems = [];
        if (err) problems.push('navigation: ' + err.slice(0, 120));
        if (status === null || status >= 500) problems.push('HTTP ' + status);
        if (status === 404) problems.push('HTTP 404');
        if (loginRedirect) problems.push('unexpected login redirect');
        if (phpErrors.length) problems.push('PHP error text: ' + phpErrors.join(' | '));
        const fatalConsole = diag.consoleErrors.filter(x => !/favicon\.ico/.test(x));
        if (fatalConsole.length) problems.push('console: ' + fatalConsole.slice(0, 2).join(' | '));
        if (diag.pageErrors.length) problems.push('pageerror: ' + diag.pageErrors.slice(0, 2).join(' | '));
        const realFailures = diag.failedRequests.filter(x => !/favicon\.ico|ui-avatars|fonts\.googleapis|cdn\.jsdelivr|fonts\.gstatic/.test(x));
        if (realFailures.length) problems.push('network: ' + realFailures.slice(0, 2).join(' | '));
        if (layout && layout.overflowX > 4) problems.push('horizontal overflow ' + layout.overflowX + 'px');
        if (layout && layout.brokenImages.length) problems.push('broken images: ' + layout.brokenImages.slice(0, 2).join(', '));

        const result = problems.length ? 'FAIL' : 'PASS';
        const shot = await screenshot(page, config.role, route, vp.name, '', PRIMARY.includes(vp.name));
        record({
          role: config.role, route, viewport: vp.name, status, finalUrl, result,
          problems, overflowX: layout?.overflowX ?? null,
          offenderCount: layout?.offenderCount ?? null,
          headings: layout?.headings ?? [],
          screenshot: path.relative(process.cwd(), shot),
        });
      }
    }
    await context.close();
  }
  await browser.close();
  const out = path.join(SHOT_ROOT, 'audit-results.json');
  fs.writeFileSync(out, JSON.stringify(reasons, null, 2));
  const fails = reasons.filter(r => r.result === 'FAIL');
  console.log(`Routes checked: ${reasons.length} | PASS: ${reasons.length - fails.length} | FAIL: ${fails.length}`);
  console.log(`Results: ${out}`);
  for (const f of fails.slice(0, 60)) console.log('FAIL', f.role, f.route, f.viewport, JSON.stringify(f.problems));
})().catch(e => { console.error('FATAL', e); process.exit(1); });
