const { test, expect } = require('@playwright/test');
const fs = require('fs');
const os = require('os');
const path = require('path');
const {
  BASE_URL,
  uniqueSuffix,
  login,
  createAcademicSetup,
} = require('./helpers');

function uniqueApplicant(tag) {
  const suffix = `${Date.now()}${Math.floor(Math.random() * 1000)}`;
  return {
    name: `Phase Four ${tag} ${suffix}`,
    email: `phase4.${tag}.${suffix}@example.test`,
    guardianName: `Guardian ${tag} ${suffix}`,
    guardianEmail: `guardian.${tag}.${suffix}@example.test`,
  };
}

function writePdf(name) {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'adm-e2e-'));
  const file = path.join(dir, name);
  fs.writeFileSync(file, Buffer.from('%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n'));
  return file;
}

async function csrfToken(page) {
  const token = await page.locator('input[name="csrf_token"]').first().getAttribute('value');
  expect(token).toBeTruthy();
  return token;
}

async function expectStatus(page, label) {
  await expect(page.locator('span.badge.fs-6')).toHaveText(label);
}

async function createApplicationThroughStaff(page, setup, applicant, options = {}) {
  const classId = options.classId || setup.classes[0].id;
  const submit = options.submit !== false;
  await page.goto(`${BASE_URL}/admissions/create.php`, { waitUntil: 'load' });
  await page.selectOption('#academic_year_id', String(setup.year.id));
  await page.selectOption('#class_id', String(classId));
  await page.fill('#applicant_name', applicant.name);
  await page.fill('#applicant_email', applicant.email);
  await page.fill('#guardian_name', applicant.guardianName);
  await page.fill('#guardian_email', applicant.guardianEmail);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'load' }),
    page.locator(`button[name="action"][value="${submit ? 'submit' : 'draft'}"]`).click(),
  ]);
  expect(page.url()).toMatch(/\/admissions\/review\.php\?id=\d+/);
  return { id: Number(new URL(page.url()).searchParams.get('id')), url: page.url() };
}

async function reviewAction(page, action, options = {}) {
  if (options.reason !== undefined) {
    await page.fill('#rejection_reason', options.reason);
  }
  const button = page.locator(`button[name="action"][value="${action}"]`);
  await expect(button).toBeVisible();
  if (['reject', 'withdraw'].includes(action)) {
    page.once('dialog', (dialog) => dialog.accept());
  }
  await Promise.all([
    page.waitForResponse((resp) => resp.url().includes('/admissions/review.php') && resp.status() === 200, { timeout: 30000 }),
    button.click(),
  ]);
  await page.waitForLoadState('load');
}

async function uploadDocument(page, fileName) {
  const filePath = writePdf(fileName);
  await page.setInputFiles('#document', filePath);
  const uploadBtn = page.locator('form:has(input[name="action"][value="upload_document"]) button[type="submit"]');
  await expect(uploadBtn).toBeVisible();
  await uploadBtn.click();
  await expect(page.locator('.alert-success')).toContainText(/uploaded/i, { timeout: 15000 });
  await expect(page.locator('table tbody tr').filter({ hasText: fileName })).toHaveCount(1);
  return filePath;
}

async function acceptApplication(page) {
  const button = page.locator('form:has(input[name="action"][value="accept"]) button[type="submit"]');
  await expect(button).toBeVisible();
  page.once('dialog', (dialog) => dialog.accept());
  await button.click();
  await page.waitForURL(/\/students\/show\.php\?id=\d+/, { waitUntil: 'load', timeout: 30000 });
  return Number(new URL(page.url()).searchParams.get('id'));
}

async function logout(page) {
  const form = page.locator('form[action$="auth/logout.php"]').first();
  await expect(form).toBeVisible();
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'load' }),
    form.locator('button[type="submit"]').click(),
  ]);
  await expect(page).toHaveURL(/\/auth\/login\.php/);
}

test.describe('Phase 4 - Admissions and student lifecycle (E2E)', () => {
  test('staff submission, review, document download, acceptance, duplicate protection and lifecycle history', async ({ page }) => {
    await login(page);
    const setup = await createAcademicSetup(page, [
      { grade: 3, section: `A${uniqueSuffix()}`, capacity: 25 },
      { grade: 3, section: `B${uniqueSuffix()}`, capacity: 25 },
    ]);
    const applicant = uniqueApplicant('accept');
    const application = await createApplicationThroughStaff(page, setup, applicant);

    const reference = (await page.locator('h4').first().innerText()).trim();
    expect(reference).toMatch(/^APP-\d{4}-\d+$/);
    const admissionNumber = (await page.locator('code').first().innerText()).trim();
    expect(admissionNumber).toMatch(/^ADM-/);
    await expectStatus(page, 'Submitted');

    await reviewAction(page, 'review');
    await expect(page.locator('.alert-success')).toContainText(/under review/i);
    await expectStatus(page, 'Under Review');

    const fileName = `birth-${uniqueSuffix()}.pdf`;
    await uploadDocument(page, fileName);
    const downloadPromise = page.waitForEvent('download');
    await page.locator('a[href*="document.php"]').first().click();
    const download = await downloadPromise;
    expect(download.suggestedFilename()).toBe(fileName);
    const downloaded = fs.readFileSync(await download.path());
    expect(downloaded.subarray(0, 4).toString()).toBe('%PDF');

    const studentId = await acceptApplication(page);
    await expect(page.locator('.alert-success')).toContainText(/accepted and student enrolled/i);
    await expect(page.getByText(`Admission: ${admissionNumber}`)).toBeVisible();
    await expect(page.getByText(applicant.guardianName).first()).toBeVisible();
    await expect(page.locator('.card').filter({ hasText: 'Lifecycle history' }).first()).toContainText(/Admitted from application/);

    await page.goto(`${BASE_URL}/students/lifecycle.php?id=${studentId}`, { waitUntil: 'load' });
    await expect(page.locator('.card').filter({ hasText: 'Guardians' }).first()).toContainText(applicant.guardianEmail);
    const historyCard = page.locator('.card').filter({ hasText: 'Enrollment history' }).first();
    await expect(historyCard.locator('tbody tr')).toHaveCount(1);
    await expect(historyCard).toContainText(/Grade 3-/);

    await page.selectOption('#transfer_year', String(setup.year.id));
    await page.selectOption('#transfer_class', String(setup.classes[1].id));
    await Promise.all([
      page.waitForResponse((resp) => resp.url().includes('/students/lifecycle.php') && resp.status() === 200, { timeout: 30000 }),
      page.getByRole('button', { name: /Transfer student/ }).click(),
    ]);
    await expect(page.locator('.alert-success')).toContainText(/transferred/i);
    await expect(historyCard.locator('tbody tr')).toHaveCount(2);
    await expect(historyCard).toContainText('transferred');
    await expect(page.locator('.card').filter({ hasText: 'Lifecycle timeline' }).first()).toContainText(/Transferred from grade/);

    page.once('dialog', (dialog) => dialog.accept());
    await Promise.all([
      page.waitForResponse((resp) => resp.url().includes('/students/lifecycle.php') && resp.status() === 200, { timeout: 30000 }),
      page.getByRole('button', { name: /Withdraw student/ }).click(),
    ]);
    await expect(page.locator('.alert-success')).toContainText(/withdrawn/i);
    await expect(page.locator('.card').filter({ hasText: 'Current placement' }).first()).toContainText(/No active enrollment/);
    await expect(historyCard.locator('tbody tr')).toHaveCount(2);
    await expect(historyCard).toContainText('Withdrawn');

    await page.selectOption('#readmit_year', String(setup.year.id));
    await page.selectOption('#readmit_class', String(setup.classes[1].id));
    await Promise.all([
      page.waitForResponse((resp) => resp.url().includes('/students/lifecycle.php') && resp.status() === 200, { timeout: 30000 }),
      page.getByRole('button', { name: /Re-admit student/ }).click(),
    ]);
    await expect(page.locator('.alert-success')).toContainText(/re-admitted/i);
    await expect(page.locator('.card').filter({ hasText: 'Current placement' }).first()).toContainText(/Grade 3-/);
    await expect(historyCard.locator('tbody tr')).toHaveCount(2);
    await expect(page.locator('.card').filter({ hasText: 'Lifecycle timeline' }).first()).toContainText(/re-admitted/i);

    await page.goto(application.url, { waitUntil: 'load' });
    await expectStatus(page, 'Accepted');
    const convertedLink = page.locator('.alert-success a[href*="students/show.php"]');
    await expect(convertedLink).toHaveCount(1);
    await expect(convertedLink).toHaveAttribute('href', new RegExp(`id=${studentId}$`));
    const token = await csrfToken(page);
    await page.request.post(application.url, { form: { csrf_token: token, action: 'accept' } });
    await page.goto(application.url, { waitUntil: 'load' });
    await expect(page.locator('.alert-success a[href*="students/show.php"]')).toHaveCount(1);
    await expect(page.locator('.alert-success a[href*="students/show.php"]')).toHaveAttribute('href', new RegExp(`id=${studentId}$`));
    await page.goto(`${BASE_URL}/students/lifecycle.php?id=${studentId}`, { waitUntil: 'load' });
    await expect(page.locator('.card').filter({ hasText: 'Enrollment history' }).first().locator('tbody tr')).toHaveCount(2);
  });

  test('waitlist, rejection, withdrawal and cross-school access denial', async ({ page }) => {
    await login(page);
    const setup = await createAcademicSetup(page, [
      { grade: 4, section: `C${uniqueSuffix()}`, capacity: 25 },
    ]);
    const applicantA = uniqueApplicant('waitlist');
    const applicationA = await createApplicationThroughStaff(page, setup, applicantA);
    const numberA = (await page.locator('code').first().innerText()).trim();
    const fileName = `report-${uniqueSuffix()}.pdf`;
    await uploadDocument(page, fileName);
    const documentHref = await page.locator('a[href*="document.php"]').first().getAttribute('href');

    await reviewAction(page, 'waitlist');
    await expect(page.locator('.alert-success')).toContainText(/waitlist/i);
    await expectStatus(page, 'Waitlisted');

    await logout(page);
    await login(page, 'schooladmin@sch002.com', 'School@123');

    await page.goto(applicationA.url, { waitUntil: 'load' });
    await expect(page).toHaveURL(/\/admissions\/index\.php/);
    await expect(page.locator('.alert-danger')).toContainText(/not found/i);

    const documentUrl = documentHref.startsWith('http')
      ? documentHref
      : new URL(documentHref, `${BASE_URL}/admissions/review.php?id=0`).toString();
    const documentResponse = await page.goto(documentUrl, { waitUntil: 'load' });
    expect(documentResponse.status()).toBe(404);

    await page.goto(`${BASE_URL}/admissions/index.php`, { waitUntil: 'load' });
    const token = await csrfToken(page);
    const crossAccept = await page.request.post(applicationA.url, {
      form: { csrf_token: token, action: 'accept' },
      maxRedirects: 0,
    });
    expect(crossAccept.status()).toBe(302);

    await page.goto(`${BASE_URL}/admissions/index.php`, { waitUntil: 'load' });
    await logout(page);
    await login(page);
    await page.goto(applicationA.url, { waitUntil: 'load' });
    await expectStatus(page, 'Waitlisted');
    await expect(page.locator('.alert-success a[href*="students/show.php"]')).toHaveCount(0);

    await reviewAction(page, 'reject', { reason: '' });
    await expect(page.locator('.alert-danger')).toContainText(/rejection reason is required/i);
    await expectStatus(page, 'Waitlisted');

    await reviewAction(page, 'reject', { reason: 'Documents could not be verified' });
    await expect(page.locator('.alert-success')).toContainText(/rejected/i);
    await expectStatus(page, 'Rejected');
    await expect(page.locator('.card').filter({ hasText: 'Application details' }).first()).toContainText('Documents could not be verified');
    await expect(page.locator('button[name="action"][value="accept"]')).toHaveCount(0);

    const applicantB = uniqueApplicant('withdraw');
    await createApplicationThroughStaff(page, setup, applicantB);
    const numberB = (await page.locator('code').first().innerText()).trim();
    expect(numberB).not.toBe(numberA);
    await reviewAction(page, 'withdraw');
    await expect(page.locator('.alert-success')).toContainText(/withdrawn/i);
    await expectStatus(page, 'Withdrawn');
    await expect(page.locator('.card').filter({ hasText: 'Audit trail' }).first()).toContainText(/withdrawn/i);
  });

  test('public application submission and class capacity enforcement', async ({ page }) => {
    await login(page);
    const setup = await createAcademicSetup(page, [
      { grade: 5, section: `S${uniqueSuffix()}`, capacity: 1 },
      { grade: 5, section: `N${uniqueSuffix()}`, capacity: 25 },
    ]);
    await logout(page);

    const publicApplicant = uniqueApplicant('public');
    await page.goto(`${BASE_URL}/admissions/apply_public.php?school=SCH001`, { waitUntil: 'load' });
    await page.selectOption('#academic_year_id', String(setup.year.id));
    await page.selectOption('#class_id', String(setup.classes[1].id));
    await page.fill('#applicant_name', publicApplicant.name);
    await page.fill('#applicant_email', publicApplicant.email);
    await page.fill('#guardian_name', publicApplicant.guardianName);
    await page.fill('#guardian_email', publicApplicant.guardianEmail);
    await page.setInputFiles('#document', writePdf(`public-${uniqueSuffix()}.pdf`));
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'load' }),
      page.getByRole('button', { name: /Submit application/ }).click(),
    ]);
    const success = page.locator('.alert-success');
    await expect(success).toContainText('Application submitted');
    await expect(success).toContainText(/Reference: APP-/);
    const reference = (await success.innerText()).match(/Reference:\s*(APP-[^\s·]+)/)[1];

    await login(page);
    await page.goto(`${BASE_URL}/admissions/index.php?search=${encodeURIComponent(publicApplicant.email)}`, { waitUntil: 'load' });
    const publicRow = page.locator('tbody tr').filter({ hasText: publicApplicant.email });
    await expect(publicRow).toHaveCount(1);
    await expect(publicRow).toContainText(reference);
    await publicRow.getByRole('link', { name: publicApplicant.name }).click();
    await expect(page.locator('h4').first()).toContainText(reference);
    await expectStatus(page, 'Submitted');
    await expect(page.locator('table tbody tr').filter({ hasText: 'public-' })).toHaveCount(1);

    const smallClass = setup.classes[0];
    const applicantA = uniqueApplicant('capacityA');
    const applicantB = uniqueApplicant('capacityB');
    await createApplicationThroughStaff(page, setup, applicantA, { classId: smallClass.id });
    await acceptApplication(page);
    await expect(page.locator('.alert-success')).toContainText(/accepted and student enrolled/i);

    await createApplicationThroughStaff(page, setup, applicantB, { classId: smallClass.id });
    await expect(page.locator('.alert-success')).toBeVisible();
    await expect(page.locator('.card').filter({ hasText: 'Review actions' }).first()).toContainText(/Class is full/);
    const fullButton = page.locator('form:has(input[name="action"][value="accept"]) button[type="submit"]');
    await expect(fullButton).toBeDisabled();

    const token = await csrfToken(page);
    const response = await page.request.post(page.url(), {
      form: { csrf_token: token, action: 'accept' },
    });
    expect(await response.text()).toContain('full capacity');
    await page.goto(page.url(), { waitUntil: 'load' });
    await expectStatus(page, 'Submitted');
    await expect(page.locator('.alert-success a[href*="students/show.php"]')).toHaveCount(0);
  });
});
