import { chromium } from 'playwright';
import assert from 'node:assert/strict';
import { SMTPServer } from 'smtp-server';

const base = 'http://127.0.0.1:8099';
const roles = {
    super_admin: ['/super-admin'],
    school_admin: ['/school-admin', '/campus/labs', '/campus/league', '/campus/careers', '/school-admin/announcements', '/school-admin/announcements/create',
        '/academic/classes', '/academic/classes/create', '/academic/sections', '/academic/sections/create',
        '/student/students', '/student/students/create'],
    admin: ['/school-admin'],
    principal: ['/principal', '/principal/workspace', '/principal/expenses', '/principal/expenses/create'],
    accountant: ['/accountant', '/accountant/finance-desk', '/accountant/fees/create'],
    hr_manager: ['/hr', '/hr/employees', '/hr/employees/create', '/hr/leave', '/hr/payroll'],
    librarian: ['/library', '/library/issues', '/library/issues/create'],
    transport_manager: ['/transport', '/transport/allocations', '/transport/allocations/create'],
    teacher: ['/teacher', '/teacher/courses', '/teacher/courses/create'],
    student: ['/student', '/campus/league', '/campus/labs', '/campus/careers', '/profile', '/notifications'],
    parent: ['/parent', '/parent/children', '/parent/attendance', '/parent/grades',
        '/parent/fees', '/parent/leave-requests', '/parent/messages'],
};
const failures = [];
let checks = 0;
let delivered = false;
const smtp = new SMTPServer({
    disabledCommands: ['AUTH', 'STARTTLS'],
    onData(stream, session, done) {
        let body = '';
        stream.on('data', chunk => { body += chunk; });
        stream.on('end', () => {
            delivered = session.envelope.rcptTo[0].address === 'person@example.test'
                && body.replace(/=\r?\n/g, '').includes('/reset-password/');
            done();
        });
    },
});
const browser = await chromium.launch();
await new Promise(resolve => smtp.listen(2525, '127.0.0.1', resolve));
async function inspect(page, path) {
    const response = await page.goto(base + path);
    if (new URL(page.url()).pathname !== path || response.status() !== 200) {
        failures.push([path, response.status(), 'unexpected response']);
        return;
    }
    if (path === '/accountant/finance-desk') assert.equal(await page.locator('[name=payment_date]').count(), 1);
    for (const width of [360, 390, 768, 1366, 1920]) {
        await page.setViewportSize({width, height: 850});
        await page.evaluate(async () => { await document.fonts.ready; await new Promise(requestAnimationFrame); });
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
        if (overflow > 1) failures.push([path, width, overflow]);
        checks++;
    }
}
try {
    const guest = await browser.newPage();
    for (const path of ['/', '/login', '/schools', '/events', '/register', '/contact', '/forgot-password']) {
        await inspect(guest, path);
    }
    await guest.fill('[name=email]', 'person@example.test');
    await Promise.all([guest.waitForNavigation(), guest.locator('[name=email]').press('Enter')]);
    if (!delivered) failures.push(['SMTP reset']);
    else console.log('Local SMTP received reset link');
    await guest.close();

    for (const [role, paths] of Object.entries(roles)) {
        const page = await browser.newPage();
        page.setDefaultTimeout(8000);
        page.setDefaultNavigationTimeout(30000);
        const submit = async action => {
            const [response] = await Promise.all([
                page.waitForNavigation(),
                page.locator('form[action$="/' + action + '"] button').last().click(),
            ]);
            assert.equal(response.status(), 200);
            console.log('Submitted', action);
        };
        page.on('pageerror', err => failures.push([role, 'browser exception', err.name]));
        try {
            await page.goto(base + '/login');
            await page.fill('#email', (role === 'accountant' ? 'person' : role) + '@example.test');
            await page.fill('#password', process.env.QA_PASSWORD);
            await Promise.all([page.waitForNavigation(), page.locator('#password').press('Enter')]);
            if (new URL(page.url()).pathname !== paths[0]) failures.push([role, 'landing']);
            for (const path of paths) await inspect(page, path);
            if (role === 'school_admin') {
                await page.goto(base + '/school-admin/announcements/create');
                await page.fill('[name=title]', 'QA study session');
                await page.fill('[name=content]', 'Practice exercises');
                await page.selectOption('[name=target_roles]', 'student');
                await submit('announcements');
                await page.goto(base + '/campus/labs');
                await page.fill('[name=room]', 'QA Media Lab');
                await page.fill('[name=capacity]', '2');
                await page.fill('[name=starts_at]', '2030-03-04T10:00');
                await page.fill('[name=ends_at]', '2030-03-04T11:00');
                await submit('labs');
                await page.goto(base + '/campus/careers');
                await page.fill('[name=title]', 'Assistant designer');
                await page.fill('[name=company]', 'QA studio');
                await page.fill('[name=description]', 'On campus');
                await page.fill('[name=deadline]', '2030-04-01');
                await submit('careers');
            }
            await page.goto(base + paths[0]);
            await page.locator('.ac-hero').waitFor();
            for (const href of await page.locator('.ac-hero a').evaluateAll(links => links.map(link => link.getAttribute('href')))) {
                if (href.startsWith('#')) assert.equal(await page.locator(href).count(), 1, href);
                else assert.equal((await page.request.get(href, {maxRedirects:0})).status(), 200, role + ' shortcut ' + href);
            }
            if (role === 'student') {
                await page.setViewportSize({width:360, height:850});
                await page.locator('#ac-menu').click();
                await page.locator('#sidebar .ac-nav[href$="#fees"]').click();
                await page.waitForURL('**/student#fees');
                await page.locator('#fees summary').first().click();
                await page.locator('#fees details[open]').getByText('PKR 2.75', {exact:true}).waitFor();
                await page.locator('#results').getByText('Practice assignment').waitFor();
                await page.getByText('87.5%', {exact:true}).waitFor();
                await page.setViewportSize({width:1366, height:850});
                await page.goto(base + '/campus/labs');
                await submit('book');
                await page.getByText('Reserved', {exact:true}).waitFor();
                await page.goto(base + '/campus/careers');
                await page.fill('[name=summary]', 'Student designer');
                await page.fill('[name=education]', 'Art school');
                await page.fill('[name=skills]', 'Sketching');
                await submit('cv');
                await page.check('[name=share]');
                await submit('apply');
                await page.getByText('Application · Submitted').waitFor();
                await page.goto(base + '/campus/league');
                await page.getByText('Earned', {exact:true}).first().waitFor();
                await page.goto(base + '/notifications');
                await page.getByText('QA study session', {exact:true}).first().waitFor();
            }
            if (role === 'accountant') {
                await page.goto(base + '/accountant/finance-desk');
                await page.fill('[name=amount]', '1.25');
                await submit('payment');
                await page.getByText('PKR 2.75', {exact:true}).first().waitFor();
            }
            if (role === 'teacher') {
                await page.goto(base + '/teacher');
                await page.selectOption('[name=status]', 'Present');
                await submit('take-attendance');
                await page.getByText('1 present / 0 absent').first().waitFor();
                await page.fill('[name=title]', 'Practice assignment');
                await page.fill('[name=max_score]', '20');
                await page.fill('[name=due_date]', '2030-01-01');
                await submit('assignment-create');
                await page.fill('[name=score]', '17.50');
                await submit('assignment-submit');
            }
            if (role === 'parent') {
                await page.goto(base + '/parent/attendance');
                await page.getByText('Present: 1', {exact:true}).first().waitFor();
                await page.goto(base + '/parent/fees');
                await page.getByText('Unpaid: PKR 2.75', {exact:true}).first().waitFor();
            }
            if (role === 'parent') {
                await page.goto(base + '/parent');
                const link = await page.locator('a[href*="/parent/children/"]').first().getAttribute('href', {timeout: 3000});
                await inspect(page, new URL(link, base).pathname);
            }
            await page.goto(base + paths[0]);
            await Promise.all([page.waitForNavigation(), page.locator('form[action$="/logout"]').first()
                .evaluate(form => form.requestSubmit(), undefined, {timeout: 3000})]);
            if (new URL(page.url()).pathname !== '/login') failures.push([role, 'logout']);
            await page.goto(base + '/dashboard');
            if (new URL(page.url()).pathname !== '/login') failures.push([role, 'session']);
            console.log('Checked role', role);
        } catch (error) {
            failures.push([role, error.name, new URL(page.url()).pathname]);
        } finally {
            await page.close();
        }
    }
    const times = [];
    await Promise.all(Array.from({length: 4}, async () => {
        for (let i = 0; i < 10; i++) {
            const start = performance.now();
            const response = await fetch(base + ['/', '/schools', '/login', '/events'][i % 4]);
            await response.arrayBuffer();
            assert.equal(response.status, 200);
            times.push(performance.now() - start);
        }
    }));
    times.sort((a,b) => a-b);
    console.log('40 requests at concurrency 4, p50/p95 ms', Math.round(times[19]), Math.round(times[37]));
    console.log('Viewport checks', checks);
    for (const failure of failures) console.log('QA failure', ...failure);
    assert.equal(failures.length, 0);
} finally {
    smtp.close();
    await browser.close();
}
