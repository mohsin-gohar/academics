import { chromium } from 'playwright';
import assert from 'node:assert/strict';

const browser = await chromium.launch();
try {
    const page = await browser.newPage();
    const failures = [];
    for (const path of ['/', '/login', '/schools', '/events', '/register', '/forgot-password', '/contact']) {
        const response = await page.goto('http://127.0.0.1:8099' + path, { waitUntil: 'load' });
        assert.equal(response.status(), 200, path);
        for (const width of [360, 390, 768, 1366, 1920]) {
            await page.setViewportSize({ width, height: 850 });
            await page.evaluate(() => document.fonts.ready);
            const overflow = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
            if (overflow > 1) failures.push({path,width,overflow});
        }
        console.log('Checked five widths', path);
    }
    assert.deepEqual(failures, []);
} finally {
    await browser.close();
}
