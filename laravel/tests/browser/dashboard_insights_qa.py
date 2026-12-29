"""Private local-only dashboard and quick-action route contract; synthetic accounts only."""
import os, sys, json, time, subprocess, urllib.request
from pathlib import Path
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright
if len(sys.argv)!=5: raise SystemExit("Usage: dashboard_insights_qa.py <laravel> <php> <chromium> <output>")
app=Path(sys.argv[1]).resolve(); out=Path(sys.argv[4]).resolve()
if os.environ.get('APP_ENV')!='testing' or os.environ.get('DB_CONNECTION')!='sqlite' or Path(os.environ.get('DB_DATABASE','')).name!='qa.sqlite' or not os.environ.get('QA_PASSWORD') or (app/'.env').exists() or (app/'bootstrap/cache/config.php').exists():
    raise SystemExit("Use a disposable synthetic SQLite fixture and code-only workspace")
base='http://127.0.0.1:18765'
assert os.environ.get('APP_URL') == base
out.mkdir(parents=True,exist_ok=True)
dashboard={
'super_admin':('/super-admin','Platform command center'),
'school_admin':('/school-admin','Campus command center'),
'admin':('/school-admin','Campus command center'),
'principal':('/principal','Academic command center'),
'accountant':('/accountant','Finance command center'),
'hr_manager':('/hr','People operations center'),
'librarian':('/library','Circulation center'),
'transport_manager':('/transport','Fleet operations center'),
'teacher':('/teacher','Teaching command center'),
'student':('/student','My learning center'),
'parent':('/parent','Family overview')}
results={'roles':[],'routes':[],'mobile':[],'errors':[],'external':[]}
with (out/'server.log').open('w') as server_log:
 server=subprocess.Popen([sys.argv[2],'-S','127.0.0.1:18765',str(app/'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],cwd=app/'public',stdout=server_log,stderr=server_log)
 try:
  for i in range(30):
   try:
    with urllib.request.urlopen(base+'/login',timeout=2) as r: assert r.status==200 and b'Welcome back' in r.read()
    break
   except Exception: time.sleep(.2)
  else: raise RuntimeError('Disposable server unavailable')
  with sync_playwright() as p:
   browser=p.chromium.launch(executable_path=sys.argv[3],headless=True,args=['--no-sandbox'])
   def context(width=1280,height=800):
    c=browser.new_context(viewport={'width':width,'height':height})
    def intercept(r):
     if r.request.url.startswith(base+'/'):r.continue_()
     else: results['external'].append(urlparse(r.request.url).netloc);r.abort()
    c.route('**/*',intercept);return c
   def sign_in(c,role):
    pg=c.new_page();pg.set_default_timeout(8000)
    pg.on('pageerror',lambda e:results['errors'].append({'role':role,'error':str(e)[:200]}))
    pg.goto(base+'/login',wait_until='domcontentloaded')
    pg.locator('#email').fill(role+'@example.test');pg.locator('#password').fill(os.environ['QA_PASSWORD'])
    pg.get_by_role('button',name='Sign In').click();pg.wait_for_load_state('domcontentloaded')
    expected,title=dashboard[role]
    assert urlparse(pg.url).path==expected and pg.locator('[data-dashboard-insights]').get_by_role('heading',name=title).is_visible()
    assert not pg.evaluate('document.documentElement.scrollWidth > innerWidth+2')
    return pg
   for role in dashboard:
    c=context();pg=sign_in(c,role);pg.screenshot(path=str(out/(role+'-desktop.png')),full_page=True)
    links=pg.locator('[data-dashboard-insights] .acinsight-actions a').evaluate_all('xs=>xs.map(x=>({url:x.href,label:x.innerText.trim()}))')
    assert links
    for link in links:
     assert link['url'].startswith(base+'/')
     r=pg.goto(link['url'],wait_until='domcontentloaded'); actual=urlparse(pg.url).path;expected=urlparse(link['url']).path
     assert r.status==200 and actual==expected,(role,link,actual,r.status)
     assert len(pg.locator('main').inner_text())>10
     results['routes'].append({'role':role,'action':link['label'],'requested':expected,'actual':actual,'status':r.status,'title':pg.title()})
    results['roles'].append(role);c.close()
   for role in ['school_admin','student','parent']:
    c=context(360,800);pg=sign_in(c,role)
    # The chart and all cards must remain inside the mobile viewport.
    assert pg.locator('[data-dashboard-insights]').evaluate('el=>el.getBoundingClientRect().right<=innerWidth')
    pg.screenshot(path=str(out/(role+'-mobile.png')),full_page=True);results['mobile'].append(role);c.close()
   browser.close()
 finally:
  server.terminate();server.wait(timeout=10)
(out/'route-contract.json').write_text(json.dumps(results,indent=2))
assert len(results['roles'])==11 and len(results['mobile'])==3 and not results['errors'] and not results['external']
print("Dashboard route contract:",len(results['roles']),"roles;",len(results['routes']),"exact quick-action destinations;",len(results['mobile']),"mobile previews; no errors or external calls.")
