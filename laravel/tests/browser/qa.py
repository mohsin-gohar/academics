import os,sys,json,time,subprocess,urllib.request
from pathlib import Path
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright
if len(sys.argv)!=5:
 raise SystemExit('Usage: python qa.py <laravel-dir> <php> <chromium> <disposable-output-dir>')
if os.environ.get('APP_ENV')!='testing' or os.environ.get('DB_CONNECTION')!='sqlite' or Path(os.environ.get('DB_DATABASE','')).name!='qa.sqlite' or not os.environ.get('QA_PASSWORD'):
 raise SystemExit('Only a deliberately prepared disposable QA SQLite database is accepted')
root=Path(sys.argv[4]).resolve()
root.mkdir(parents=True,exist_ok=True)
app=Path(sys.argv[1]).resolve()
php=sys.argv[2];base='http://127.0.0.1:18765'
server_log=open(root/'server-live.log','w')
server=subprocess.Popen([php,'-S','127.0.0.1:18765',str(app/'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],cwd=app/'public',stdout=server_log,stderr=server_log)
roles={'super_admin':'/super-admin','school_admin':'/school-admin','admin':'/school-admin','principal':'/principal','accountant':'/accountant','hr_manager':'/hr','librarian':'/library','transport_manager':'/transport','teacher':'/teacher','student':'/student','parent':'/parent'}
result={'public':[],'roles':[],'errors':[],'blocked_external':[],'mobile':[],'actions':[]}
try:
 for i in range(30):
  try:
   with urllib.request.urlopen(base+'/login',timeout=2) as r: assert r.status==200 and b'Welcome back' in r.read()
   break
  except Exception:
   time.sleep(.2)
 else: raise RuntimeError('Local test server not reachable in same job')
 with sync_playwright() as p:
  browser=p.chromium.launch(executable_path=sys.argv[3],headless=True,args=['--no-sandbox'])
  def context(width=1280,height=800):
   c=browser.new_context(viewport={'width':width,'height':height},accept_downloads=True)
   def route(r):
    url=r.request.url
    if url.startswith(base+'/'):r.continue_()
    else: 
     result['blocked_external'].append(urlparse(url).netloc)
     r.abort()
   c.route('**/*',route)
   return c
  def page(c, label):
   pg=c.new_page()
   pg.set_default_timeout(6000)
   pg.on('pageerror',lambda e:result['errors'].append({'role':label,'url':urlparse(pg.url).path,'error':str(e)[:220]}))
   return pg
  def visit(pg,path):
   response=pg.goto(base+path,wait_until='domcontentloaded',timeout=10000)
   return {'path':path,'status':response.status,'final':urlparse(pg.url).path,'title':pg.title(),'overflow':pg.evaluate('document.documentElement.scrollWidth > innerWidth+2')}
  c=context();pg=page(c,'public')
  for path in ['/','/schools','/school/QA-A','/events','/contact','/register','/login','/forgot-password']:
   result['public'].append(visit(pg,path))
  c.close()
  for role,dashboard in roles.items():
   c=context();pg=page(c,role)
   visit(pg,'/login');pg.locator('#email').fill(role+'@example.test');pg.locator('#password').fill(os.environ['QA_PASSWORD']);pg.get_by_role('button',name='Sign In').click()
   pg.wait_for_load_state('domcontentloaded')
   summary={'role':role,'expected':dashboard,'login_final':urlparse(pg.url).path,'links':[]}
   if summary['login_final'] != dashboard:
    summary['error']='Login not routed to expected dashboard'; result['roles'].append(summary);c.close();continue
   pg.screenshot(path=str(root/(role+'-desktop.png')),full_page=True)
   paths=pg.locator('main a[href], nav a[href]').evaluate_all("""xs=>[...new Set(xs.map(x=>x.href))]""")
   paths=[urlparse(x).path+('?' +urlparse(x).query if urlparse(x).query else '') for x in paths if x.startswith(base+'/') and not urlparse(x).fragment and '/export' not in x]
   for path in paths:
    try: summary['links'].append(visit(pg,path))
    except Exception as e:summary['links'].append({'path':path,'error':str(e)[:250]})
   try:
    if role=='student':
     visit(pg,dashboard);pg.get_by_role('button',name='Mark complete').first.click()
     pg.wait_for_load_state('domcontentloaded')
     assert pg.get_by_text('Completed',exact=True).count()>0
     assert pg.get_by_text('92.5%',exact=True).count()>0
     result['actions'].append({'role':role,'action':'complete own task, retain 92.5% assessment','pass':True})
    elif role=='school_admin':
     visit(pg,'/school-admin/reports')
     with pg.expect_download() as dl: pg.get_by_role('link',name='Download report CSV').click()
     assert dl.value.suggested_filename=='school-report.csv'
     result['actions'].append({'role':role,'action':'CSV download','pass':True})
    elif role=='parent':
     visit(pg,'/parent/grades')
     assert pg.get_by_text('92.5%',exact=True).count()>0
     assert not pg.get_by_text('Foreign hidden pupil',exact=True).count()
     result['actions'].append({'role':role,'action':'linked child marks','pass':True})
   except Exception as e: result['actions'].append({'role':role,'pass':False,'error':str(e)[:300]})
   result['roles'].append(summary);c.close()
  for role in ['school_admin','student','parent']:
   c=context(360,800);pg=page(c,role+'-mobile')
   visit(pg,'/login');pg.locator('#email').fill(role+'@example.test');pg.locator('#password').fill(os.environ['QA_PASSWORD']);pg.get_by_role('button',name='Sign In').click();pg.wait_for_load_state('domcontentloaded')
   pg.screenshot(path=str(root/(role+'-mobile.png')),full_page=True)
   sidebar=pg.locator('#sidebar')
   closed=sidebar.evaluate('x=>x.getBoundingClientRect().right <= 1') if sidebar.count() else False
   toggle=pg.get_by_role('button',name='Open navigation')
   if toggle.count():
    toggle.click();pg.wait_for_timeout(350)
   opened=sidebar.evaluate('x=>x.getBoundingClientRect().left >= -1') if sidebar.count() else False
   result['mobile'].append({'role':role,'path':urlparse(pg.url).path,'overflow':pg.evaluate('document.documentElement.scrollWidth > innerWidth+2'),'sidebar_closed':closed,'sidebar_opened':opened})
   if sidebar.get_by_role('button',name='Close navigation').count():
    sidebar.get_by_role('button',name='Close navigation').click();pg.wait_for_timeout(350)
   result['mobile'][-1]['sidebar_reclosed']=sidebar.evaluate('x=>x.getBoundingClientRect().right <= 1')
   assert result['mobile'][-1]['sidebar_reclosed']
   c.close()
  browser.close()
except Exception as e:result['fatal']=str(e)
finally:
 server.terminate();server.wait(timeout=10);server_log.close()
 result['blocked_external']=sorted(set(result['blocked_external']))
 (root/'result.json').write_text(json.dumps(result,indent=2))
 print(json.dumps({'fatal':result.get('fatal'),'public':result['public'],'roles':[{**r,'links':len(r['links']),'bad':[x for x in r['links'] if x.get('error') or x.get('status',0)!=200 or x.get('final')=='/login']} for r in result['roles']],'errors':result['errors'][:30],'mobile':result['mobile'],'external':result['blocked_external'],'actions':result['actions']},indent=2))

if result.get('fatal') or result['errors'] or result['blocked_external'] or len(result['roles'])!=11 or len(result['mobile'])!=3 or any(x['login_final']!=x['expected'] for x in result['roles']) or any(x.get('status')!=200 or x.get('final')=='/login' or x.get('overflow') for r in result['roles'] for x in r['links']) or any(x['status']!=200 or x['overflow'] for x in result['public']) or any(not x['pass'] for x in result['actions']) or any(x['overflow'] or not (x['sidebar_closed'] and x['sidebar_opened'] and x['sidebar_reclosed']) for x in result['mobile']):
 sys.exit(1)
