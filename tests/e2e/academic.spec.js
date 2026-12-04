const { test, expect } = require('@playwright/test');
const {
  BASE_URL,
  uniqueYearLabel,
  uniqueSuffix,
  login,
  createYear,
  createClass,
} = require('./helpers');

test.describe('Phase 3 - Academic Foundation workflows (E2E)', () => {
  test('academic year create, archive and re-activate flows through the browser', async ({ page }) => {
    await login(page);
    const { row } = await createYear(page, uniqueYearLabel());

    page.once('dialog', (dialog) => dialog.accept());
    await row.locator('form:has(input[name="action"][value="archive"]) button[type="submit"]').click();
    await expect(page.locator('.alert-success')).toContainText(/archived/i);
    await expect(row.locator('td .badge').nth(1)).toHaveText(/No/i);

    page.once('dialog', (dialog) => dialog.accept());
    await row.locator('form:has(input[name="action"][value="activate"]) button[type="submit"]').click();
    await expect(page.locator('.alert-success')).toContainText(/activated/i);
    await expect(row.locator('td .badge').nth(1)).toHaveText(/Yes/i);
  });

  test('academic term creation flow through the browser', async ({ page }) => {
    await login(page);
    const label = uniqueYearLabel();
    const { id: yearId } = await createYear(page, label);
    const termName = `Fall ${label.slice(0, 4)}-${uniqueSuffix()}`;

    await page.goto(`${BASE_URL}/academic/terms/index.php?year_id=${yearId}`, { waitUntil: 'networkidle' });
    await expect(page.locator('.card-header').filter({ hasText: 'Terms' }).first()).toBeVisible();
    await page.getByRole('button', { name: /Add Term/i }).click();
    const modal = page.locator('#termModal');
    await expect(modal).toBeVisible({ timeout: 5000 });
    await modal.locator('input[name="name"]').fill(termName);
    await modal.locator('input[name="start_date"]').fill(`${label.slice(0, 4)}-09-01`);
    await modal.locator('input[name="end_date"]').fill(`${label.slice(0, 4)}-12-15`);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle' }),
      modal.locator('button[type="submit"]').click(),
    ]);
    await expect(page.locator('.alert-success')).toContainText(/created/i);
    await expect(page.locator('tbody tr').filter({ hasText: termName })).toHaveCount(1);
  });

  test('academic class creation and deletion flow through the browser', async ({ page }) => {
    await login(page);
    const label = uniqueYearLabel();
    const { id: yearId } = await createYear(page, label);
    const section = `E${uniqueSuffix()}`;
    const { row } = await createClass(page, yearId, 5, section, 25);

    page.once('dialog', (dialog) => dialog.accept());
    await row.locator('form:has(input[name="action"][value="delete_class"]) button[type="submit"]').click();
    await expect(page.locator('.alert-success')).toContainText(/deleted/i);
    await expect(page.locator('tbody tr').filter({ hasText: section })).toHaveCount(0);
  });

  test('student enrollment flow through the browser with duplicate prevention', async ({ page }) => {
    await login(page);
    const label = uniqueYearLabel();
    const { id: yearId } = await createYear(page, label);
    const section = `N${uniqueSuffix()}`;
    const { id: classId } = await createClass(page, yearId, 6, section, 25);

    await page.goto(`${BASE_URL}/academic/enrollments/index.php?year_id=${yearId}&class_id=${classId}`, { waitUntil: 'networkidle' });
    await expect(page.locator('.card-header').filter({ hasText: 'Enrollment Records' }).first()).toBeVisible();
    const enrollForm = page.locator('form[action="save.php"]:has(input[name="action"][value="enroll"])');
    const studentSelect = enrollForm.locator('select[name="student_id"]');
    await expect(studentSelect).toBeVisible();
    const options = studentSelect.locator('option');
    expect(await options.count()).toBeGreaterThan(1);
    const studentId = await options.nth(1).getAttribute('value');

    await studentSelect.selectOption(studentId);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle' }),
      enrollForm.locator('button[type="submit"]').click(),
    ]);
    await expect(page.locator('.alert-success')).toContainText(/enrolled/i);

    await page.locator('form[action="save.php"]:has(input[name="action"][value="enroll"]) select[name="student_id"]').selectOption(studentId);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle' }),
      page.locator('form[action="save.php"]:has(input[name="action"][value="enroll"]) button[type="submit"]').click(),
    ]);
    await expect(page.locator('.alert-danger')).toContainText(/already enrolled/i);
  });
});
