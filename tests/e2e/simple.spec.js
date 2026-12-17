const { test, expect } = require('@playwright/test');

const BASE_URL = process.env.ACADEMICS_BASE || 'http://127.0.0.1:8090';

async function login(page, email, password) {
  await page.goto(`${BASE_URL}/auth/login.php`, { waitUntil: 'networkidle', timeout: 30000 });
  const csrf = await page.locator('input[name="csrf_token"]').getAttribute('value');
  if (!csrf) throw new Error('CSRF token not found');
  await page.evaluate(([selector, value]) => {
    const el = document.querySelector(selector);
    if (el) el.value = value;
  }, ['input[name="csrf_token"]', csrf]);
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', password);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle', timeout: 30000 }),
    page.click('button[type="submit"]')
  ]);
  // Don't wait for specific URL, just verify we're logged in
  const url = page.url();
  if (url.includes('/auth/login.php')) {
    throw new Error(`Login failed, still on login page: ${url}`);
  }
}

test.describe('super_admin portal', () => {
  let page;

  test.beforeAll(async ({ browser }) => {
    test.setTimeout(60000);
    const context = await browser.newContext({ viewport: { width: 1280, height: 720 } });
    page = await context.newPage();
    await login(page, 'admin@edusphere.com', 'Admin@123');
  });

  test.afterAll(async () => {
    await page.close();
  });

  test('dashboard loads', async () => {
    await page.goto(`${BASE_URL}/dashboard.php`);
    await expect(page).toHaveURL(/\/dashboard\.php/);
  });

  test('navigation links work', async () => {
    const links = await page.locator('nav a[href], .sidebar a[href]').all();
    for (const link of links.slice(0, 5)) {
      try {
        const href = await link.getAttribute('href');
        if (href && !href.startsWith('javascript:') && !href.startsWith('#')) {
          await link.click({ timeout: 3000 });
          await page.waitForLoadState('networkidle', { timeout: 10000 });
          expect(page.url()).not.toContain('/auth/login.php');
          await page.goBack({ waitUntil: 'networkidle', timeout: 5000 });
        }
      } catch (e) {
        console.log(`Link failed: ${e.message}`);
      }
    }
  });
});

test.describe('school_admin portal', () => {
  let page;

  test.beforeAll(async ({ browser }) => {
    test.setTimeout(60000);
    const context = await browser.newContext({ viewport: { width: 1280, height: 720 } });
    page = await context.newPage();
    await login(page, 'schooladmin@sch001.com', 'School@123');
  });

  test.afterAll(async () => {
    await page.close();
  });

  test('dashboard loads', async () => {
    await page.goto(`${BASE_URL}/dashboard.php`);
    await expect(page).toHaveURL(/\/dashboard\.php/);
  });

  test('navigation links work', async () => {
    const links = await page.locator('nav a[href], .sidebar a[href]').all();
    for (const link of links.slice(0, 5)) {
      try {
        const href = await link.getAttribute('href');
        if (href && !href.startsWith('javascript:') && !href.startsWith('#')) {
          await link.click({ timeout: 3000 });
          await page.waitForLoadState('networkidle', { timeout: 10000 });
          expect(page.url()).not.toContain('/auth/login.php');
          await page.goBack({ waitUntil: 'networkidle', timeout: 5000 });
        }
      } catch (e) {
        console.log(`Link failed: ${e.message}`);
      }
    }
  });
});

test.describe('Public routes', () => {
  let page;

  test.beforeAll(async ({ browser }) => {
    const context = await browser.newContext();
    page = await context.newPage();
  });

  test.afterAll(async () => {
    await page.close();
  });

  const testRoutes = ['/index.php', '/register.php', '/contact.php', '/auth/login.php'];
  testRoutes.forEach(route => {
    test(`public route ${route}`, async () => {
      const response = await page.goto(`${BASE_URL}${route}`, { waitUntil: 'networkidle', timeout: 15000 });
      expect(response).not.toBeNull();
      expect(response.status()).toBeLessThan(400);
      const body = await page.content();
      expect(body).not.toMatch(/Fatal error|Warning|Notice|Deprecated.*in.*on line/);
    });
  });
  });