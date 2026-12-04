const { expect } = require('@playwright/test');

const BASE_URL = process.env.ACADEMICS_BASE || 'http://127.0.0.1:8090';

let yearCounter = 0;

function uniqueYearLabel() {
  yearCounter++;
  const year = 2400 + ((Date.now() + yearCounter * 137) % 500);
  return `${year}-${year + 1}`;
}

function uniqueSuffix() {
  return String(Date.now()).slice(-6) + String(Math.floor(Math.random() * 900) + 100);
}

async function login(page, email = 'schooladmin@sch001.com', password = 'School@123') {
  await page.goto(`${BASE_URL}/auth/login.php`, { waitUntil: 'load', timeout: 30000 });
  const csrf = await page.locator('input[name="csrf_token"]').getAttribute('value');
  if (!csrf) throw new Error('CSRF token not found');
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', password);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'load', timeout: 30000 }).catch(() => {}),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForLoadState('domcontentloaded');
  if (page.url().includes('/auth/login.php')) throw new Error(`Login failed for ${email}: ${page.url()}`);
}

async function createYear(page, label) {
  for (let attempt = 0; attempt < 4; attempt++) {
    const candidate = attempt === 0 ? label : uniqueYearLabel();
    await page.goto(`${BASE_URL}/academic/years/index.php`, { waitUntil: 'load' });
    await expect(page.locator('.card-header').filter({ hasText: 'Academic Years' }).first()).toBeVisible();
    await page.getByRole('button', { name: /Add Year/i }).click();
    const modal = page.locator('#yearModal');
    await expect(modal).toBeVisible({ timeout: 5000 });
    await modal.locator('input[name="year_label"]').fill(candidate);
    await modal.locator('input[name="start_date"]').fill(`${candidate.slice(0, 4)}-09-01`);
    await modal.locator('input[name="end_date"]').fill(`${Number(candidate.slice(0, 4)) + 1}-06-30`);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'load' }),
      modal.locator('button[type="submit"]').click(),
    ]);
    const success = page.locator('.alert-success');
    if (await success.filter({ hasText: /created/i }).count()) {
      const row = page.locator('tbody tr').filter({ hasText: candidate });
      await expect(row).toHaveCount(1);
      const id = Number((await row.locator('td').first().innerText()).trim());
      return { row, id, label: candidate };
    }
    const duplicate = await page.locator('.alert-danger').filter({ hasText: /already exists/i }).count();
    if (!duplicate) {
      await expect(success).toContainText(/created/i);
    }
  }
  throw new Error(`Failed to create a unique academic year after retries (last label: ${label})`);
}

async function createClass(page, yearId, grade, section, capacity = 25) {
  await page.goto(`${BASE_URL}/academic/classes/index.php?year_id=${yearId}`, { waitUntil: 'load' });
  await page.getByRole('button', { name: /Add Class/i }).click();
  const modal = page.locator('#classModal');
  await expect(modal).toBeVisible({ timeout: 5000 });
  await modal.locator('input[name="grade_level"]').fill(String(grade));
  await modal.locator('input[name="section"]').fill(section);
  await modal.locator('input[name="capacity"]').fill(String(capacity));
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'load' }),
    modal.locator('button[type="submit"]').click(),
  ]);
  await expect(page.locator('.alert-success')).toContainText(/created/i);
  const row = page.locator('tbody tr').filter({ hasText: section });
  await expect(row).toHaveCount(1);
  const id = Number((await row.locator('td').first().innerText()).trim());
  return { row, id, grade, section, capacity };
}

async function createAcademicSetup(page, classes = [{ grade: 3, section: `A${uniqueSuffix()}`, capacity: 25 }]) {
  const year = await createYear(page, uniqueYearLabel());
  const created = [];
  for (const item of classes) {
    created.push(await createClass(page, year.id, item.grade, item.section, item.capacity));
  }
  return { year, classes: created };
}

module.exports = {
  BASE_URL,
  uniqueYearLabel,
  uniqueSuffix,
  login,
  createYear,
  createClass,
  createAcademicSetup,
};
