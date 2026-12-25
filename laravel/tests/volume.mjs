import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const base = 'http://127.0.0.1:8099';
const browser = await chromium.launch();
try {
    const page = await browser.newPage();
    await page.goto(base + '/login');
    await page.fill('#email', 'school_admin@example.test');
    await page.fill('#password', process.env.QA_PASSWORD);
    await Promise.all([page.waitForNavigation(), page.locator('#password').press('Enter')]);
    const cookies = (await page.context().cookies(base)).map(c => c.name + '=' + c.value).join('; ');
    async function read(path) {
        const response = await fetch(base + path, {
            headers: { cookie: cookies }, redirect: 'manual', signal: AbortSignal.timeout(15000),
        });
        assert.equal(response.status, 200, path);
        return response.text();
    }
    const directory = await read('/schools?q=Load&page=2');
    assert.ok(directory.includes('Load Campus 025') && !directory.includes('Load Campus 024'));
    assert.ok(directory.includes('q=Load') && directory.includes('page=3'));
    const students = await read('/student/students?page=2');
    assert.ok(students.includes('LOAD00051') && !students.includes('LOAD00050'));
    assert.ok((await read('/student/students?page=200')).includes('LOAD10000'));
    const paths = ['/', '/schools?page=2', '/student/students?page=2', '/student/students?page=100', '/school-admin'];
    for (const concurrency of [10, 25, 50]) {
        const count = concurrency === 10 ? 1000 : concurrency === 25 ? 3000 : 6000;
        const start = performance.now();
        const times = [];
        let errors = 0;
        await Promise.all(Array.from({length: concurrency}, async (_, id) => {
            for (let i = id; i < count; i += concurrency) {
                const before = performance.now();
                try {
                    const body = await read(paths[i % paths.length]);
                    if (!body.includes('</html>')) errors++;
                } catch { errors++; }
                times.push(performance.now() - before);
            }
        }));
        const rate = Math.round(count * 1000 / (performance.now() - start));
        times.sort((a,b) => a-b);
        const percentile = p => Math.round(times[Math.ceil(p * count) - 1]);
        console.log('Volume', JSON.stringify({count, concurrency, errors, rate, p50:percentile(.5), p95:percentile(.95), p99:percentile(.99)}));
        assert.equal(errors, 0);
    }
} finally {
    await browser.close();
}
