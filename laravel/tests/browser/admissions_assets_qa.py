"""Browser acceptance of the new internal desks against a disposable QA SQLite database."""
import json
import os
import subprocess
import sys
import time
import urllib.request
from pathlib import Path
from playwright.sync_api import sync_playwright

if len(sys.argv) != 5 or os.environ.get("APP_ENV") != "testing" or os.environ.get("DB_CONNECTION") != "sqlite" or Path(os.environ.get("DB_DATABASE", "")).name != "qa.sqlite" or not os.environ.get("QA_PASSWORD"):
    raise SystemExit("Only a disposable QA SQLite database with a synthetic password is allowed.")
app = Path(sys.argv[1]).resolve()
php, chromium = sys.argv[2:4]
output = Path(sys.argv[4]).resolve()
output.mkdir(parents=True, exist_ok=True)
base = "http://127.0.0.1:18765"
log = open(output/"server.log", "w")
server = subprocess.Popen([php,"-S","127.0.0.1:18765",str(app/"vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php")],cwd=app/"public",stdout=log,stderr=log)
result = {"checks": [], "errors": [], "external": []}
def check(name, passed):
    result["checks"].append({"name": name, "passed": bool(passed)})
    if not passed: raise AssertionError(name)
try:
    for _ in range(40):
        try:
            with urllib.request.urlopen(base+"/login", timeout=2) as resp:
                if resp.status==200: break
        except Exception: time.sleep(.25)
    else: raise RuntimeError("Local server not reachable.")
    with sync_playwright() as p:
        browser = p.chromium.launch(executable_path=chromium, headless=True, args=["--no-sandbox"])
        c = browser.new_context(viewport={"width":1366,"height":900})
        def route(r):
            if r.request.url.startswith(base+"/"): r.continue_()
            else:
                result["external"].append(r.request.url.split("/")[2]); r.abort()
        c.route("**/*",route)
        page=c.new_page()
        page.on("pageerror", lambda e: result["errors"].append(str(e)))
        page.set_default_timeout(8000)
        page.goto(base+"/login")
        page.locator("#email").fill("school_admin@example.test")
        page.locator("#password").fill(os.environ["QA_PASSWORD"])
        page.get_by_role("button",name="Sign In").click()
        page.wait_for_url(base+"/school-admin")
        check("School admin login",page.url.endswith("/school-admin"))
        page.locator('nav a[href$="/admissions"]').click()
        page.locator("#applicant-name").fill("QA New Admission")
        page.locator("#applicant-email").fill("new.admission@example.test")
        page.locator("#guardian-name").fill("Synthetic Guardian")
        page.locator("#class-interest").fill("Grade 8")
        page.get_by_role("button",name="Record application").click()
        card=page.locator("details").filter(has_text="QA New Admission")
        card.locator("summary").click()
        card.get_by_role("button",name="Under review").click()
        card=page.locator("details").filter(has_text="QA New Admission"); card.locator("summary").click()
        card.get_by_role("button",name="Accepted").click()
        card=page.locator("details").filter(has_text="QA New Admission"); card.locator("summary").click()
        card.get_by_role("button",name="Enroll student").click()
        card=page.locator("details").filter(has_text="QA New Admission"); card.locator("summary").click()
        check("Admission enrolled via actual UI",card.get_by_text("Enrolled",exact=True).is_visible())
        check("Student record linked",card.get_by_role("link",name="Student",exact=False).count()==1)
        page.screenshot(path=str(output/"admissions-enrolled.png"),full_page=True)
        card.get_by_role("link",name="Student",exact=False).click()
        check("Student edit route available",page.locator("main").get_by_text("QA New Admission",exact=False).count()>0 or page.locator("input[name=full_name]").input_value()=="QA New Admission")
        page.locator('nav a[href$="/school-assets"]').click()
        page.locator("#asset-code").fill("QA-PC-01")
        page.locator("#asset-name").fill("QA Laboratory PC")
        page.locator("#asset-category").fill("IT")
        page.locator("#asset-location").fill("Lab A")
        page.get_by_role("button",name="Register asset").click()
        asset=page.locator("details").filter(has_text="QA-PC-01");asset.locator("summary").click()
        asset.locator("input[name=issue]").fill("QA maintenance inspection")
        asset.get_by_role("button",name="Open maintenance").click()
        check("Maintenance request visible",page.get_by_text("QA maintenance inspection",exact=False).count()>0)
        page.locator("textarea[name=resolution]").fill("QA inspection completed")
        page.get_by_role("button",name="Complete maintenance").click()
        asset=page.locator("details").filter(has_text="QA-PC-01");asset.locator("summary").click()
        asset.get_by_role("button",name="Retire asset").click()
        check("Asset retired with completed history",page.get_by_text("QA inspection completed",exact=False).count()>0 and page.locator("details").filter(has_text="QA-PC-01").get_by_text("Retired",exact=True).count()>0)
        page.screenshot(path=str(output/"asset-register.png"),full_page=True)
        browser.close()
except Exception as e:
    result["fatal"] = str(e)
finally:
    server.terminate()
    server.wait(timeout=10)
    log.close()
    (output/"result.json").write_text(json.dumps(result,indent=2))
print(json.dumps(result,indent=2))
if result.get("fatal") or result["errors"] or result["external"] or not all(x["passed"] for x in result["checks"]): sys.exit(1)
