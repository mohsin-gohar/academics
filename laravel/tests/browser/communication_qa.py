"""Synthetic campus notice and private notification browser acceptance."""
import json, os, subprocess, sys, time, urllib.request
from datetime import date
from pathlib import Path

from playwright.sync_api import sync_playwright

if len(sys.argv) != 5:
    raise SystemExit("Usage: communication_qa.py <laravel-dir> <php> <chromium> <disposable-output-dir>")
db = Path(os.environ.get("DB_DATABASE", ""))
if (os.environ.get("APP_ENV") != "testing" or os.environ.get("DB_CONNECTION") != "sqlite"
        or db.name != "qa.sqlite" or not db.is_file() or not os.environ.get("QA_PASSWORD")):
    raise SystemExit("Only a deliberately prepared disposable QA SQLite fixture is allowed")
app, output = Path(sys.argv[1]).resolve(), Path(sys.argv[4]).resolve()
output.mkdir(parents=True, exist_ok=True)
base = "http://127.0.0.1:18768"
result = {"checks": [], "external": [], "errors": []}
with (output / "server.log").open("w") as log:
    server = subprocess.Popen([sys.argv[2], "-S", "127.0.0.1:18768", str(app / "vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php")], cwd=app / "public", stdout=log, stderr=log)
    try:
        for _ in range(30):
            try:
                with urllib.request.urlopen(base + "/login", timeout=2) as response:
                    assert response.status == 200
                break
            except Exception:
                time.sleep(.2)
        else:
            raise RuntimeError("Loopback server unavailable")
        with sync_playwright() as p:
            browser = p.chromium.launch(executable_path=sys.argv[3], headless=True, args=["--no-sandbox"])
            def login(role, path):
                context = browser.new_context(viewport={"width": 1440, "height": 900})
                def route(request):
                    if request.request.url.startswith(base + "/"):
                        request.continue_()
                    else:
                        result["external"].append(request.request.url)
                        request.abort()
                context.route("**/*", route)
                page = context.new_page()
                page.set_default_timeout(6000)
                page.on("pageerror", lambda e: result["errors"].append(str(e)[:200]))
                page.goto(base + "/login", wait_until="networkidle")
                page.locator("#email").fill(role + "@example.test")
                page.locator("#password").fill(os.environ["QA_PASSWORD"])
                page.get_by_role("button", name="Sign In").click()
                page.wait_for_url(base + path)
                return context, page
            def go(page, path):
                response = page.goto(base + path, wait_until="networkidle")
                assert response.status == 200, (path, response.status)
            admin_c, admin = login("school_admin", "/school-admin")
            parent_c, parent = login("parent", "/parent")
            student_c, student = login("student", "/student")
            go(admin, "/campus-alerts")
            admin.get_by_label("Title", exact=True).fill("Synthetic closure rehearsal")
            admin.get_by_label("Notice type").select_option(label="Emergency Closure")
            admin.get_by_label("Audience", exact=True).select_option("parent")
            admin.get_by_label("Effective date").fill(date.today().isoformat())
            admin.get_by_label("Last visible date").fill(date.today().isoformat())
            admin.get_by_label("Notice text").fill("Fictional test-only notice; not a real closure.")
            admin.get_by_label("I confirm that this campus notice and its audience are correct.").check()
            admin.get_by_role("button", name="Publish notice").click()
            admin.wait_for_load_state("networkidle")
            assert "Campus notice scheduled or published" in admin.locator("main").inner_text()
            result["checks"].append("School administrator publishes confirmed parent-only in-app notice.")
            go(parent, "/parent")
            assert "Synthetic closure rehearsal" in parent.get_by_test_id("campus-notice").inner_text()
            parent.screenshot(path=str(output/"parent-campus-notice.png"), full_page=True)
            go(student, "/student")
            assert student.get_by_test_id("campus-notice").count() == 0
            go(student, "/campus-alerts")
            assert "Synthetic closure rehearsal" not in student.locator("main").inner_text()
            result["checks"].append("Parent sees dashboard banner; student cannot see targeted notice.")
            go(parent, "/notifications")
            parent.get_by_role("button", name="Mark Read", exact=True).click()
            parent.wait_for_load_state("networkidle")
            assert parent.get_by_role("button", name="Mark Unread", exact=True).count() == 1
            parent.get_by_role("button", name="Mark Unread", exact=True).click()
            parent.wait_for_load_state("networkidle")
            assert parent.get_by_role("button", name="Mark Read", exact=True).count() == 1
            parent.get_by_role("button", name="Mark All as Read", exact=True).click()
            parent.wait_for_load_state("networkidle")
            assert parent.get_by_role("button", name="Mark Unread", exact=True).count() == 1
            go(student, "/notifications")
            assert student.get_by_role("button", name="Mark Read", exact=True).count() == 1
            result["checks"].append("Personal notification read/unread/read-all forms work without changing another user.")
            go(admin, "/campus-alerts")
            admin.get_by_role("button", name="Revoke notice").click()
            admin.wait_for_load_state("networkidle")
            assert "Status: Revoked" in admin.locator("main").inner_text()
            go(parent, "/parent")
            assert parent.get_by_test_id("campus-notice").count() == 0
            result["checks"].append("Revoked notice stays in admin history and disappears from existing parent session.")
            assert not result["external"] and not result["errors"], result
            for context in (admin_c, parent_c, student_c):
                context.close()
            browser.close()
    finally:
        server.terminate()
        server.wait(timeout=15)
        (output / "result.json").write_text(json.dumps(result, indent=2))
print(json.dumps(result, indent=2))
