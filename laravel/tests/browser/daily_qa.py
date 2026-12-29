"""Actual synthetic timetable and leave workflow through browser forms."""
import json
import os
import subprocess
import sys
import time
import urllib.request
from datetime import date, timedelta
from pathlib import Path

from playwright.sync_api import sync_playwright

if len(sys.argv) != 5:
    raise SystemExit("Usage: daily_qa.py <laravel-dir> <php> <chromium> <disposable-output-dir>")
db = Path(os.environ.get("DB_DATABASE", ""))
if (os.environ.get("APP_ENV") != "testing" or os.environ.get("DB_CONNECTION") != "sqlite"
        or db.name != "qa.sqlite" or not db.is_file() or not os.environ.get("QA_PASSWORD")):
    raise SystemExit("Only a deliberately prepared disposable QA SQLite fixture is allowed")
app = Path(sys.argv[1]).resolve()
out = Path(sys.argv[4]).resolve()
out.mkdir(parents=True, exist_ok=True)
base = "http://127.0.0.1:18767"
result = {"checks": [], "external": [], "errors": []}
with (out / "server.log").open("w") as log:
    server = subprocess.Popen([sys.argv[2], "-S", "127.0.0.1:18767", str(app / "vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php")], cwd=app / "public", stdout=log, stderr=log)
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
            go(admin, "/timetable")
            admin.get_by_label("Course / assigned teacher").select_option(label="QA Maths / QA teacher")
            admin.get_by_label("Weekday").select_option(label="Monday")
            admin.get_by_label("Start", exact=True).fill("09:00")
            admin.get_by_label("End", exact=True).fill("10:00")
            admin.get_by_label("Room (optional)").fill("QA Room 1")
            admin.get_by_role("button", name="Add slot").click()
            admin.wait_for_load_state("networkidle")
            assert "Weekly timetable slot created." in admin.locator("main").inner_text()
            admin.screenshot(path=str(out/"timetable.png"), full_page=True)
            result["checks"].append("School admin scheduled actual weekly course.")
            student_c, student = login("student", "/student")
            parent_c, parent = login("parent", "/parent")
            teacher_c, teacher = login("teacher", "/teacher")
            for page in (student, parent, teacher):
                go(page, "/timetable")
                assert "QA Maths" in page.locator("main").inner_text()
                assert "09:00–10:00" in page.locator("main").inner_text()
                assert page.get_by_role("button", name="Add slot").count() == 0
            result["checks"].append("Student, linked parent and teacher view real slot; no management control.")
            go(parent, "/parent/leave-requests")
            parent.get_by_label("Type", exact=True).select_option(label="Personal")
            parent.get_by_label("Start date").fill((date.today()+timedelta(days=1)).isoformat())
            parent.get_by_label("End date").fill((date.today()+timedelta(days=2)).isoformat())
            parent.get_by_label("Reason (only information needed for review)").fill("Synthetic leave browser rehearsal")
            parent.get_by_role("button", name="Submit request").click()
            parent.wait_for_load_state("networkidle")
            assert "Pending" in parent.locator("main").inner_text()
            go(student, "/my-leave")
            assert "Pending" in student.locator("main").inner_text()
            result["checks"].append("Parent submits linked child leave; student sees pending request.")
            principal_c, principal = login("principal", "/principal")
            go(principal, "/principal/workspace")
            assert "Synthetic leave browser rehearsal" in principal.locator("main").inner_text()
            principal.on("dialog", lambda d: d.accept())
            principal.get_by_role("button", name="Approve", exact=True).click()
            principal.wait_for_load_state("networkidle")
            assert "Leave request decision recorded." in principal.locator("main").inner_text()
            go(parent, "/parent/leave-requests")
            go(student, "/my-leave")
            for page in (parent, student):
                assert "Approved" in page.locator("main").inner_text()
            parent.screenshot(path=str(out/"leave-approved.png"), full_page=True)
            result["checks"].append("Principal approves through real form; parent/student see approved status.")
            go(admin, "/timetable")
            admin.get_by_role("button", name="Cancel slot").click()
            admin.wait_for_load_state("networkidle")
            assert "Cancelled" in admin.locator("main").inner_text()
            go(student, "/timetable")
            assert "QA Maths" not in student.locator("main").inner_text()
            result["checks"].append("Cancellation retains admin history but hides slot from student.")
            assert not result["external"] and not result["errors"], result
            for context in (admin_c, student_c, parent_c, teacher_c, principal_c):
                context.close()
            browser.close()
    finally:
        server.terminate()
        server.wait(timeout=15)
        (out / "result.json").write_text(json.dumps(result, indent=2))
print(json.dumps(result, indent=2))
