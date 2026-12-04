const { test, expect } = require('@playwright/test');

const BASE_URL = process.env.ACADEMICS_BASE || 'http://127.0.0.1:8090';

const viewports = [
  { name: 'desktop', width: 1280, height: 800 },
  { name: 'tablet', width: 768, height: 1024 },
  { name: 'mobile', width: 390, height: 844 },
];

const roles = [
  { role: 'super_admin', email: 'admin@edusphere.com', password: 'Admin@123', home: '/dashboard.php', pages: ['/admin/schools.php', '/students/index.php', '/search.php?q=Second'] },
  { role: 'school_admin', email: 'schooladmin@sch001.com', password: 'School@123', home: '/school-admin/dashboard.php', pages: ['/students/index.php', '/fees/invoices.php', '/reports/index.php'] },
  { role: 'admin', email: 'admin@sch001.com', password: 'Admin@123', home: '/dashboard.php', pages: ['/students/index.php', '/attendance/index.php', '/admin/users.php'] },
  { role: 'teacher', email: 'teacher@sch001.com', password: 'Teacher@123', home: '/dashboard.php', pages: ['/attendance/mark.php', '/grades/index.php', '/tasks/index.php'] },
  { role: 'student', email: 'student@sch001.com', password: 'Student@123', home: '/dashboard.php', pages: ['/grades/my.php', '/fees/my.php', '/attendance/my.php'] },
  { role: 'parent', email: 'parent@sch001.com', password: 'Parent@123', home: '/parent/dashboard.php', pages: ['/parent/fees.php', '/parent/grades.php', '/parent/attendance.php', '/parent/progress.php', '/parent/announcements.php', '/tasks/index.php', '/tasks/show.php?id=1'] },
];

async function login(page, email, password) {
  await page.goto(`${BASE_URL}/auth/login.php`);
  const csrf = await page.locator('input[name="csrf_token"]').getAttribute('value');
  await page.evaluate(([selector, value]) => {
    const el = document.querySelector(selector);
    if (el) el.value = value;
  }, ['input[name="csrf_token"]', csrf || '']);
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', password);
  await page.click('button[type="submit"]');
  await page.waitForLoadState('domcontentloaded');
  await expect(page).not.toHaveURL(/auth\/login\.php/);
}

async function expectTenantSafe(page, path) {
  const response = await page.goto(`${BASE_URL}${path}`);
  expect(response, path).not.toBeNull();
  expect(response.status(), path).toBeLessThan(400);
  await expect(page).not.toHaveURL(/auth\/login\.php/);
  const body = await page.locator('body').innerText();
  expect(body, path).not.toMatch(/Fatal error|Uncaught/);
  expect(body, path).not.toContain('Second School Student');
  expect(body, path).not.toContain('Second School Course');
  expect(body, path).not.toContain('Second School Event');
}

for (const account of roles) {
  test(`${account.role} portal on desktop, tablet, and mobile`, async ({ page }) => {
    await login(page, account.email, account.password);
    for (const viewport of viewports) {
      await page.setViewportSize({ width: viewport.width, height: viewport.height });
      await expectTenantSafe(page, account.home);
      for (const path of account.pages) {
        await expectTenantSafe(page, path);
      }
      if (account.role === 'parent') {
        await page.goto(`${BASE_URL}/tasks/index.php`);
        await expect(page.locator('.task-status-select')).toHaveCount(0);

        const csrfToken = await page.locator('meta[name="csrf-token"]').getAttribute('content');
        expect(csrfToken).toBeTruthy();
        const updateResponse = await page.request.post(`${BASE_URL}/ajax/update_status.php`, {
          headers: { 'X-CSRF-Token': csrfToken },
          data: { task_id: 1, status: 'Completed' },
        });
        expect(updateResponse.status(), 'parent task status API').toBe(403);

        await page.goto(`${BASE_URL}/tasks/show.php?id=1`);
        await expect(page.locator('form[action="update_status.php"]')).toHaveCount(0);

        const unlinkedTask = await page.goto(`${BASE_URL}/tasks/show.php?id=3`);
        expect(unlinkedTask, 'unlinked same-school child task').not.toBeNull();
        expect(unlinkedTask.status(), 'unlinked same-school child task').toBe(403);
        await expect(page).toHaveURL(/errors\/403\.php/);

        const foreignTask = await page.goto(`${BASE_URL}/tasks/show.php?id=2`);
        expect(foreignTask, 'foreign-school child task').not.toBeNull();
        expect(foreignTask.status(), 'foreign-school child task').toBe(403);
        await expect(page).toHaveURL(/errors\/403\.php/);
      }
    }
  });
}
