const { chromium } = require('playwright');
const fs = require('fs');
(async () => {
  const browser = await chromium.launch({ headless: true });
  const results = [];
  const routes = { school_admin: ['/dashboard','/academic/classes','/academic/sections','/student/students','/hr/employees','/grades'], accountant: ['/accountant/finance-desk','/accountant/fees/create'], teacher: ['/teacher','/teacher/courses'], student: ['/student'], parent: ['/parent'], hr_manager: ['/hr/payroll','/hr/leave'], librarian: ['/library/issues'], transport_manager: ['/transport/allocations'], principal: ['/principal/workspace'], super_admin: ['/super-admin/schools'] };
  for (const [role, paths] of Object.entries(routes)) {
    const context = await browser.newContext();
    const page = await context.newPage();
    await page.goto('http://127.0.0.1:8193/login');
    await page.locator('[name=email]').fill(role+'@example.test');
    await page.locator('[name=password]').fill('AuditOnly12345');
    await Promise.all([page.waitForURL(url => !url.pathname.includes('/login'), {waitUntil:'domcontentloaded'}), page.locator('button[type=submit]').click()]);
    for (const width of [360,390,768,1366,1920]) {
      await page.setViewportSize({width,height:900});
      for (const path of paths) {
        const response = await page.goto('http://127.0.0.1:8193'+path,{waitUntil:'domcontentloaded'});
        await page.waitForTimeout(150);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1);
        results.push({role,path,width,status:response.status(),overflow});
      }
    }
    if (role === 'accountant') {
      await page.goto('http://127.0.0.1:8193/accountant/fees/create');
      await page.locator('[name=student_id]').selectOption({index:1});
      await page.locator('[name=title]').fill('Browser synthetic tuition');
      await page.locator('[name=amount]').fill('100.00');
      await page.locator('[name=due_date]').fill(new Date().toISOString().slice(0,10));
      await Promise.all([page.waitForURL('**/accountant/finance-desk'),page.getByRole('button',{name:'Create Invoice',exact:true}).click()]);
      const newestInvoice = await page.locator('[name=invoice_id] option').evaluateAll(options => options.reduce((id, option) => Number(option.value) > Number(id) ? option.value : id, '0'));
      await page.locator('[name=invoice_id]').selectOption(newestInvoice);
      await page.locator('[name=amount]').fill('60.00');
      await Promise.all([page.waitForLoadState('load'),page.locator('form[action$="/accountant/payment"] button').click()]);
      await page.waitForFunction(()=>document.body.textContent.includes('Payment recorded successfully.'));
      results.push({role,path:'invoice-create-and-partial-payment',width:1920,status:200,overflow:false});
    }
    await context.close();
  }
  const publicPage = await browser.newPage();
  for(const width of [360,390,768,1366,1920]) {
    await publicPage.setViewportSize({width,height:900});
    for(const path of ['/','/schools','/events','/contact','/register','/login','/forgot-password']) {
      const response=await publicPage.goto('http://127.0.0.1:8193'+path,{waitUntil:'domcontentloaded'});
      results.push({role:'guest',path,width,status:response.status(),overflow:await publicPage.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1)});
    }
  }
  await browser.close();
  fs.writeFileSync('scratch/audit-responsive-results.json',JSON.stringify(results,null,2));
  const failures=results.filter(r=>r.status>=400||r.overflow);
  console.log(JSON.stringify({checks:results.length,failures},null,2));
  if(failures.length) process.exitCode=1;
})().catch(e=>{console.error(e.message);process.exit(1);});
