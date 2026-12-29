"""Synthetic local-browser acceptance for the authenticated portal additions."""
import os,sys,json,time,subprocess,urllib.request
from datetime import datetime,timedelta
from pathlib import Path
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright
if len(sys.argv)!=5: raise SystemExit("Usage: portal_features_qa.py <laravel> <php> <chromium> <output>")
app=Path(sys.argv[1]).resolve();out=Path(sys.argv[4]).resolve()
if os.environ.get("APP_ENV")!="testing" or os.environ.get("DB_CONNECTION")!="sqlite" or Path(os.environ.get("DB_DATABASE","")).name!="qa.sqlite" or not os.environ.get("QA_PASSWORD") or (app/".env").exists() or (app/"bootstrap/cache/config.php").exists():
    raise SystemExit("Run only in a code-only disposable synthetic workspace")
base="http://127.0.0.1:18765";assert os.environ.get("APP_URL")==base
out.mkdir(parents=True,exist_ok=True);evidence={"checks":[],"errors":[],"external":[]}
def record(name):evidence["checks"].append(name);print("PASS "+name,flush=True)
with (out/"server.log").open("w") as log:
 server=subprocess.Popen([sys.argv[2],"-S","127.0.0.1:18765",str(app/"vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php")],cwd=app/"public",stdout=log,stderr=log)
 try:
  for i in range(30):
   try:
    with urllib.request.urlopen(base+"/login",timeout=2) as response:assert response.status==200 and b"Welcome back" in response.read()
    break
   except Exception:time.sleep(.2)
  else:raise RuntimeError("Local server unavailable")
  with sync_playwright() as pw:
   br=pw.chromium.launch(executable_path=sys.argv[3],headless=True,args=["--no-sandbox"])
   def login(role,viewport={"width":1280,"height":800}):
    context=br.new_context(viewport=viewport)
    def route(r):
     if r.request.url.startswith(base+"/"):r.continue_()
     else:evidence["external"].append(urlparse(r.request.url).netloc);r.abort()
    context.route("**/*",route)
    page=context.new_page();page.set_default_timeout(8000);page.on("pageerror",lambda e:evidence["errors"].append(str(e)[:250]))
    page.goto(base+"/login");page.locator("#email").fill(role+"@example.test");page.locator("#password").fill(os.environ["QA_PASSWORD"]);page.get_by_role("button",name="Sign In").click();page.wait_for_load_state("domcontentloaded")
    assert urlparse(page.url).path!="/login"
    return context,page
   def go(page,path,heading):
    r=page.goto(base+path,wait_until="domcontentloaded");assert r.status==200 and urlparse(page.url).path==path.split("?")[0],(path,page.url,r.status);assert page.get_by_role("heading",name=heading).first.is_visible()
   def submit(page,form,button=None):
    with page.expect_navigation(wait_until="domcontentloaded",timeout=12000):
     (form.get_by_role("button",name=button,exact=True) if button else form.locator("button[type=submit], button").first).click()
    # all expected writes use a redirect to an authenticated page
    assert urlparse(page.url).path not in ["/login","/register"]
   admin,a=login("school_admin")
   go(a,"/admission-followups","Admissions follow-ups");a.get_by_text("Add manual enquiry",exact=True).click()
   f=a.locator("form").filter(has=a.locator("#lead-name"));f.locator("#lead-name").fill("QA counselling lead");f.locator("#lead-email").fill("qa.guardian@example.test");f.locator("#lead-interest").fill("QA Grade 6")
   submit(a,f,"Record enquiry");assert a.get_by_text("QA counselling lead",exact=True).is_visible();a.screenshot(path=str(out/"admission-followups.png"),full_page=True)
   record("Admissions inquiry created in browser")
   go(a,"/campus-activities","Workshops, events & lab reservations");a.get_by_text("Schedule an activity",exact=True).click()
   f=a.locator("form").filter(has=a.locator("#activity-title"));f.locator("#activity-title").fill("QA Lab Workshop");f.locator("#activity-capacity").fill("3");f.locator("#activity-resource").fill("QA Lab");f.locator("#activity-timezone").select_option("UTC")
   starts=datetime.utcnow()+timedelta(days=3)
   f.locator("#activity-start").fill(starts.strftime("%Y-%m-%dT%H:%M"));f.locator("#activity-end").fill((starts+timedelta(hours=1)).strftime("%Y-%m-%dT%H:%M"))
   submit(a,f,"Schedule activity");assert a.get_by_role("heading",name="QA Lab Workshop").is_visible();record("Internal lab/workshop scheduled")
   go(a,"/recognition","Campus recognition")
   f=a.locator("form").filter(has=a.locator("input[type=checkbox][name=enabled]"));f.locator("input[type=checkbox][name=enabled]").check();submit(a,f,"Save recognition settings")
   f=a.locator("form").filter(has=a.locator("input[name=name]"));f.locator("input[name=name]").fill("QA Skill Badge");f.locator("textarea[name=criteria]").fill("Staff-verified synthetic achievement");f.locator("input[name=points]").fill("25");submit(a,f,"Create recognition")
   f=a.locator("form").filter(has=a.locator("select[name=student_id]"));f.locator("select[name=student_id]").select_option(label="QA Child · QA-ST1");f.locator("select[name=badge_id]").select_option(label="QA Skill Badge (25 pts)");submit(a,f,"Record award this month");assert a.get_by_text("QA Skill Badge",exact=True).count()>0;record("Staff-verified badge awarded")
   go(a,"/career","Career & placement portal");f=a.locator("form").filter(has=a.locator("input[type=checkbox][name=enabled]"));f.locator("input[type=checkbox]").check();submit(a,f,"Save setting")
   a.get_by_text("Post internal opportunity",exact=True).click();f=a.locator("form").filter(has=a.locator("input[name=organization]"));f.locator("input[name=title]").fill("QA internship");f.locator("input[name=organization]").fill("QA employer");f.locator("textarea[name=description]").fill("Synthetic internal opportunity");f.locator("input[name=deadline]").fill((datetime.utcnow()+timedelta(days=7)).strftime("%Y-%m-%d"));submit(a,f,"Post opportunity")
   assert a.get_by_role("heading",name="QA internship").is_visible();record("Optional adult learner opportunity posted")
   go(a,"/campus-targets","Campus performance targets")
   f=a.locator("form").filter(has=a.locator("input[name=metric][value=enrollments]"));f.locator("input[name=target]").fill("10");submit(a,f,"Save target");assert a.get_by_text("Target: 10.00 students",exact=True).is_visible();record("Real configurable campus target")
   admin.close()
   teacher,t=login("teacher")
   go(t,"/curriculum","Course curriculum & progress");t.get_by_text("Add planned topic",exact=True).click();f=t.locator("form").filter(has=t.locator("input[name=title]")).first;f.locator("input[name=title]").fill("QA Curriculum Topic");f.locator("textarea[name=objectives]").fill("Synthetic learning objectives");submit(t,f,"Add topic")
   t.get_by_text("Log session completion",exact=True).click();f=t.locator("form").filter(has=t.locator("input[name=delivered_on]"));f.locator("textarea[name=staff_summary]").fill("Private QA session note");submit(t,f,"Record actual delivery")
   assert t.get_by_text("1 of 1 planned topics delivered",exact=True).is_visible()
   t.get_by_text("Publish learning resource",exact=True).click();f=t.locator("form").filter(has=t.locator("textarea[name=content]"));f.locator("input[name=title]").fill("QA Prep Material");f.locator("textarea[name=content]").fill("Synthetic prep material");submit(t,f,"Publish resource");t.screenshot(path=str(out/"curriculum.png"),full_page=True);record("Curriculum delivery and exam prep published")
   go(t,"/teacher/online-assignments","Online text assignments & projects");f=t.locator("form").filter(has=t.locator("#online-title"));f.locator("#online-title").fill("QA Course Project");f.locator("#online-type").select_option("project");f.locator("#online-prompt").fill("Synthetic project brief");f.locator("#online-due").fill((datetime.utcnow()+timedelta(days=4)).strftime("%Y-%m-%d"));submit(t,f,"Publish text assignment");assert t.get_by_text("QA Course Project",exact=True).is_visible();record("Project published through existing assessment workflow")
   teacher.close()
   stud,s=login("student")
   go(s,"/campus-activities","Workshops, events & lab reservations");f=s.locator("form").filter(has=s.get_by_role("button",name="Reserve free seat",exact=True));submit(s,f,"Reserve free seat");assert s.get_by_text("Your seat is reserved.",exact=True).is_visible();s.screenshot(path=str(out/"activity-booking.png"),full_page=True);record("Student reserved a workshop seat")
   go(s,"/recognition","My achievements");assert s.get_by_text("QA Skill Badge",exact=True).count()>=1;s.screenshot(path=str(out/"recognition.png"),full_page=True);record("Private recognition visible to learner")
   go(s,"/student/fees","My fee statement");assert s.get_by_text("PKR 64.75",exact=True).is_visible();s.get_by_role("link",name="Print voucher").click();s.wait_for_load_state("domcontentloaded");assert s.get_by_text("Current remaining: PKR 64.75",exact=True).is_visible();s.screenshot(path=str(out/"fee-voucher.png"),full_page=True);record("Own printable voucher with correct partial balance")
   go(s,"/student/assignments","My assignments & projects");f=s.locator("form").filter(has=s.get_by_role("button",name="Submit project",exact=True));f.locator("textarea[name=answer]").fill("QA project write-up");submit(s,f,"Submit project");assert s.get_by_text("QA project write-up",exact=True).is_visible();record("Student submitted course project")
   go(s,"/career","Career & placement portal");f=s.locator("form").filter(has=s.locator("input[name=headline]"));f.locator("input[name=headline]").fill("QA private student CV");f.locator("textarea[name=skills]").fill("SQL");f.locator("textarea[name=education]").fill("QA course");submit(s,f,"Save private CV")
   s.get_by_text("Apply internally",exact=True).click();f=s.locator("form").filter(has=s.locator("input[name=share_internal]"));f.locator("input[name=share_internal]").check();submit(s,f,"Submit internal application");assert s.get_by_text("Submitted",exact=True).count()>0;s.screenshot(path=str(out/"career.png"),full_page=True);record("Eligible adult learner submitted internal application")
   go(s,"/student-support","Student support desk");s.get_by_text("New support request",exact=True).click();f=s.locator("form").filter(has=s.locator("input[name=subject]"));f.locator("input[name=subject]").fill("QA class transfer question");f.locator("select[name=category]").select_option("class_transfer");f.locator("textarea[name=description]").fill("Synthetic school support request.");submit(s,f,"Submit private request");assert s.get_by_role("heading",name="QA class transfer question").is_visible();s.screenshot(path=str(out/"support-desk.png"),full_page=True);record("Student support request recorded")
   go(s,"/student/attendance-history","My attendance history");assert s.get_by_text("Recorded attendance rate: Not recorded",exact=True).is_visible();record("Monthly attendance history with missing-record state")
   stud.close()
   mobile,m=login("student",{"width":360,"height":800})
   for path,heading in [("/student/fees","My fee statement"),("/campus-activities","Workshops, events & lab reservations"),("/recognition","My achievements"),("/curriculum","Course curriculum & progress"),("/student-support","Student support desk"),("/student/attendance-history","My attendance history")]:
    go(m,path,heading);assert not m.evaluate("document.documentElement.scrollWidth>innerWidth+2"),path
   mobile.close();record("Six new student portal pages fit mobile viewport");br.close()
 finally:
  server.terminate();server.wait(timeout=10)
(out/"feature-evidence.json").write_text(json.dumps(evidence,indent=2))
assert not evidence["errors"] and not evidence["external"],evidence
print("Browser feature checks:",len(evidence["checks"]),"PASS; zero page errors and external requests.")
