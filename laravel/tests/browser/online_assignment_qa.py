"""Synthetic student-to-teacher browser acceptance; no real accounts or network traffic."""
import json, os, subprocess, sys, time, urllib.request
from pathlib import Path
from playwright.sync_api import sync_playwright
if len(sys.argv)!=5 or os.environ.get("APP_ENV")!="testing" or os.environ.get("DB_CONNECTION")!="sqlite" or Path(os.environ.get("DB_DATABASE","")).name!="qa.sqlite" or not os.environ.get("QA_PASSWORD"):
    raise SystemExit("Disposable synthetic QA SQLite required.")
app=Path(sys.argv[1]).resolve();php,chromium=sys.argv[2:4];output=Path(sys.argv[4]).resolve()
output.mkdir(parents=True,exist_ok=True);base="http://127.0.0.1:18765"
log=open(output/"server.log","w");server=subprocess.Popen([php,"-S","127.0.0.1:18765",str(app/"vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php")],cwd=app/"public",stdout=log,stderr=log)
result={"checks":[],"errors":[],"external":[]}
def check(name,value):
    result["checks"].append({"name":name,"passed":bool(value)})
    if not value: raise AssertionError(name)
try:
    for _ in range(40):
        try:
            with urllib.request.urlopen(base+"/login",timeout=2) as r:
                if r.status==200: break
        except Exception: time.sleep(.25)
    else: raise RuntimeError("Loopback server not reachable.")
    with sync_playwright() as p:
        browser=p.chromium.launch(executable_path=chromium,headless=True,args=["--no-sandbox"])
        def sign_in(role,dashboard):
            c=browser.new_context(viewport={"width":1366,"height":900})
            def route(r):
                if r.request.url.startswith(base+"/"): r.continue_()
                else: result["external"].append(r.request.url.split("/")[2]);r.abort()
            c.route("**/*",route)
            page=c.new_page();page.set_default_timeout(8000);page.on("pageerror",lambda e:result["errors"].append(str(e)))
            page.goto(base+"/login");page.locator("#email").fill(role+"@example.test");page.locator("#password").fill(os.environ["QA_PASSWORD"])
            page.get_by_role("button",name="Sign In").click();page.wait_for_url(base+dashboard)
            return c,page
        tc,t=sign_in("teacher","/teacher")
        t.locator('nav a[href$="/teacher/online-assignments"]').click();t.locator("#online-course").select_option(label="QA Maths")
        t.locator("#online-title").fill("QA Text Assignment");t.locator("#online-prompt").fill("Explain the concept in one sentence.")
        today=t.locator("#online-due").get_attribute("min");t.locator("#online-due").fill(today);t.locator("#online-max").fill("20")
        t.get_by_role("button",name="Publish text assignment").click()
        check("Teacher published text assignment",t.get_by_text("QA Text Assignment",exact=True).is_visible())
        sc,s=sign_in("student","/student");s.locator('nav a[href$="/student/assignments"]').click()
        check("Enrolled student sees prompt",s.get_by_text("QA Text Assignment",exact=True).is_visible())
        s.locator("textarea[name=answer]").fill("My synthetic plain-text answer.");s.get_by_role("button",name="Submit assignment").click()
        check("Student submitted and awaits review",s.get_by_text("Awaiting teacher review",exact=True).is_visible())
        check("No score before teacher release",s.get_by_text("Released grade:",exact=False).count()==0)
        t.get_by_role("link",name="Review submissions").click()
        check("Teacher sees actual student answer",t.get_by_text("My synthetic plain-text answer.",exact=True).is_visible())
        t.screenshot(path=str(output/"teacher-review.png"),full_page=True)
        t.locator("input[name=score]").fill("0");t.locator("textarea[name=feedback]").fill("Please review the lesson.")
        t.get_by_role("button",name="Release grade").click()
        check("Teacher released zero grade",t.get_by_text("Grade released: 0.00 / 20.00",exact=True).is_visible())
        s.reload()
        check("Student sees zero and feedback",s.get_by_text("Released grade: 0.00 / 20.00",exact=True).is_visible() and s.get_by_text("Feedback: Please review the lesson.",exact=True).is_visible())
        s.screenshot(path=str(output/"student-released.png"),full_page=True)
        check("Student cannot replace submission",s.locator("textarea[name=answer]").count()==0)
        sc.close();tc.close();browser.close()
except Exception as e: result["fatal"]=str(e)
finally:
    server.terminate();server.wait(timeout=10);log.close()
    (output/"result.json").write_text(json.dumps(result,indent=2))
print(json.dumps(result,indent=2))
if result.get("fatal") or result["errors"] or result["external"] or not all(x["passed"] for x in result["checks"]): sys.exit(1)
