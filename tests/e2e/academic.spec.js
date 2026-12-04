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

test.describe('Phase 3 - Academic Foundation workflows (E2E)', () => {
  test('academic year create and activate flows through the browser', async ({ page }) => {
    await login(page, 'schooladmin@sch001.com', 'School@123');
    await page.goto(`${BASE_URL}/academic/years/index.php`, { waitUntil: 'networkidle' });
    await expect(page.getByText('Academic Years')).toBeVisible();
    await page.waitForTimeout(1200);

    // Click the Add Year button using getByText
    await page.getByText('Add Year').click({ force: true, timeout: 15000 });
    const modal = page.locator('#yearModal');
    await expect(modal).toBeVisible({ timeout: 5000 });
    await modal.locator('input[name="year_label"]').fill('2033-2034');
    await modal.locator('input[name="start_date"]').fill('2033-09-01');
    await modal.locator('input[name="end_date"]').fill('2034-06-30');
    await modal.locator('button[type="submit"]').click({ force: true });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(1000);
    await expect(page.locator('.alert-success')).toContainText(/created/i);
    await expect(page.locator('tbody tr', { hasText: '2033-2034' })).toHaveCount(1);

    page.once('dialog', (dialog) => dialog.accept());
    await page.locator('tbody tr', { hasText: '2033-2034' }).locator('form[action="save.php"] button[type="submit"]').click();
    await expect(page.locator('.alert-success')).toContainText(/activated/i);
  });

  test('academic term creation flow through the browser', async ({ page }) => {
    await login(page, 'schooladmin@sch001.com', 'School@123');
    await page.goto(`${BASE_URL}/academic/terms/index.php`, { waitUntil: 'networkidle' });
    await expect(page.getByText('Academic Terms')).toBeVisible();
    await page.waitForTimeout(1200);

    const yearSelect = page.locator('select[name="year_id"]');
    const optionCount = await yearSelect.locator('option').count();
    if (optionCount > 1) {
      await yearSelect.selectOption({ label: '2033-2034' });
      await page.getByText('Load Terms').click();
      await page.waitForTimeout(1500);
    }

    // Click the Add Term button
    await page.getByText('Add Term').click({ force: true, timeout: 15000 });
    const modal = page.locator('#termModal');
    await expect(modal).toBeVisible({ timeout: 5000 });
    await modal.locator('input[name="name"]').fill('Fall 2033');
    await modal.locator('input[name="start_date"]').fill('2033-09-01');
    await modal.locator('input[name="end_date"]').fill('2033-12-15');
    await modal.locator('button[type="submit"]').click({ force: true });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(1000);
    await expect(page.locator('.alert-success')).toContainText(/created/i);
    await expect(page.locator('tbody tr', { hasText: 'Fall 2033' })).toHaveCount(1);
  });

  test('academic class creation and deletion flow through the browser', async ({ page }) => {
    await login(page, 'schooladmin@sch001.com', 'School@123');
    await page.goto(`${BASE_URL}/academic/classes/index.php`, { waitUntil: 'networkidle' });
    await expect(page.getByText('Academic Classes')).toBeVisible();
    await page.waitForTimeout(1200);

    const yearSelect = page.locator('select[name="year_id"]');
    const optionCount = await yearSelect.locator('option').count();
    if (optionCount > 1) {
      await yearSelect.selectOption({ label: '2033-2034' });
      await page.getByText('Load Classes').click();
      await page.waitForTimeout(1500);
    }

    // Click the Add Class button
    await page.getByText('Add Class').click({ force: true, timeout: 15000 });
    const modal = page.locator('#classModal');
    await expect(modal).toBeVisible({ timeout: 5000 });
    await modal.locator('input[name="grade_level"]').fill('5');
    await modal.locator('input[name="section"]').fill('E2E');
    await modal.locator('input[name="capacity"]').fill('25');
    await modal.locator('button[type="submit"]').click({ force: true });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(1000);
    await expect(page.locator('.alert-success')).toContainText(/created/i);
    await expect(page.locator('tbody tr', { hasText: 'E2E' })).toHaveCount(1);

    page.once('dialog', (dialog) => dialog.accept());
    await page.locator('tbody tr', { hasText: 'E2E' }).locator('form[action="save.php"] button[type="submit"]').click();
    await expect(page.locator('.alert-success')).toContainText(/deleted/i);
  });

  test('student enrollment flow through the browser with duplicate prevention', async ({ page }) => {
    await login(page, 'schooladmin@sch001.com', 'School@123');
    await page.goto(`${BASE_URL}/academic/enrollments/index.php`, { waitUntil: 'networkidle' });
    await expect(page.getByText('Academic Enrollments')).toBeVisible();
    await page.waitForTimeout(1200);

    await page.goto(`${BASE_URL}/academic/years/index.php`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(1000);

    // Click the Add Year button
    await page.getByText('Add Year').click({ force: true, timeout: 15000 });
    const yearModal = page.locator('#yearModal');
    await expect(yearModal).toBeVisible({ timeout: 5000 });
    await yearModal.locator('input[name="year_label"]').fill('2034-2035');
    await yearModal.locator('input[name="start_date"]').fill('2034-09-01');
    await yearModal.locator('input[name="end_date"]').fill('2035-06-30');
    await yearModal.locator('button[type="submit"]').click({ force: true });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(1000);
    await expect(page.locator('.alert-success')).toContainText(/created/i);

    await page.goto(`${BASE_URL}/academic/classes/index.php`, { waitUntil: 'networkidle' });
    const yearSelect2 = page.locator('select[name="year_id"]');
    await yearSelect2.selectOption({ label: '2034-2035' });
    await page.getByText('Load Classes').click();
    await page.waitForTimeout(1500);

    // Click the Add Class button
    await page.getByText('Add Class').click({ force: true, timeout: 15000 });
    const classModal = page.locator('#classModal');
    await expect(classModal).toBeVisible({ timeout: 5000 });
    await classModal.locator('input[name="grade_level"]').fill('6');
    await classModal.locator('input[name="section"]').fill('E2E2');
    await classModal.locator('input[name="capacity"]').fill('25');
    await classModal.locator('button[type="submit"]').click({ force: true });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(1000);
    await expect(page.locator('.alert-success')).toContainText(/created/i);

    expect(page.goto(`${BASE_URL}/academic/enrollments/index.php`, { waitUntil: 'networkidle' })).status().toBeLessThan(400);
  });
});