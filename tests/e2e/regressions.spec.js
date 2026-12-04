const { test, expect } = require('@playwright/test');

const BASE_URL = process.env.ACADEMICS_BASE || 'http://127.0.0.1:8090';

async function login(page, email, password) {
  await page.goto(`${BASE_URL}/auth/login.php`, { waitUntil: 'networkidle', timeout: 30000 });
  const csrf = await page.locator('input[name="csrf_token"]').getAttribute('value');
  if (!csrf) throw new Error('CSRF token not found');
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', password);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle', timeout: 30000 }).catch(() => {}),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForLoadState('domcontentloaded');
  if (page.url().includes('/auth/login.php')) throw new Error(`Login failed for ${email}: ${page.url()}`);
}

test.describe('Confirmed browser bug regressions', () => {
  test('public calendar directory link no longer targets a code-less school page', async ({ page }) => {
    const response = await page.goto(`${BASE_URL}/public_events.php`, { waitUntil: 'domcontentloaded' });
    expect(response.status()).toBeLessThan(400);
    const link = page.getByRole('link', { name: /Open school directory/i });
    await expect(link).toHaveAttribute('href', /public\/index\.php/);
    const target = page.waitForResponse(r => r.url().includes('/public/'), { timeout: 15000 }).catch(() => null);
    await link.click();
    await page.waitForLoadState('domcontentloaded');
    const resp = await target;
    expect(resp, 'school directory must not 404').not.toBeNull();
    expect(resp.status()).toBeLessThan(400);
    expect(page.url()).not.toContain('public/school.php');
  });

  test('landing page has no horizontal overflow at mobile width', async ({ page }) => {
    const ctxPage = page.context().pages()[0] || page;
    await ctxPage.setViewportSize({ width: 390, height: 844 });
    const response = await ctxPage.goto(`${BASE_URL}/index.php`, { waitUntil: 'domcontentloaded' });
    expect(response.status()).toBeLessThan(400);
    await ctxPage.waitForTimeout(1500);
    const overflow = await ctxPage.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    expect(overflow).toBeLessThanOrEqual(0);
  });

  test('dashboard logout dropdown submits a CSRF-protected POST', async ({ page }) => {
    await login(page, 'teacher@sch001.com', 'Teacher@123');
    await page.goto(`${BASE_URL}/dashboard.php`, { waitUntil: 'domcontentloaded' });
    await page.locator('button[title="My account"]').click();
    const form = page.locator('.profile-dropdown form').last();
    await expect(form).toHaveCount(1);
    expect(await form.getAttribute('method')).toBe('POST');
    expect(await form.locator('input[name="csrf_token"]').getAttribute('value')).toBeTruthy();
    const respPromise = page.waitForResponse(r => r.url().includes('/auth/logout.php'), { timeout: 15000 });
    await form.locator('button[type="submit"]').click();
    const resp = await respPromise;
    expect(resp.status()).toBeLessThan(400);
    await expect(page).toHaveURL(/auth\/login\.php/);
  });

  test('task delete action is rendered as a POST form, not a GET link', async ({ page }) => {
    await login(page, 'teacher@sch001.com', 'Teacher@123');
    const response = await page.goto(`${BASE_URL}/tasks/index.php`, { waitUntil: 'domcontentloaded' });
    expect(response.status()).toBeLessThan(400);
    await page.waitForTimeout(1200);
    await expect(page.locator('a[href*="tasks/delete.php"], a[href*="delete.php"]')).toHaveCount(0);
    await expect(page.locator('form[action*="delete.php"] button[type="submit"]')).not.toHaveCount(0);
  });
});
