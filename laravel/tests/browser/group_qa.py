"""Synthetic school-owner branch acceptance: no production requests or data."""
import json
import os
import sqlite3
import subprocess
import sys
import time
import urllib.request
from pathlib import Path
from urllib.parse import urlparse

from playwright.sync_api import sync_playwright

if len(sys.argv) != 5:
    raise SystemExit("Usage: group_qa.py <laravel-dir> <php> <chromium> <disposable-output-dir>")
db_path = Path(os.environ.get("DB_DATABASE", ""))
if (os.environ.get("APP_ENV") != "testing" or os.environ.get("DB_CONNECTION") != "sqlite"
        or db_path.name != "qa.sqlite" or not db_path.is_file() or not os.environ.get("QA_PASSWORD")):
    raise SystemExit("Only a deliberately prepared disposable QA SQLite fixture is allowed")
app = Path(sys.argv[1]).resolve()
out = Path(sys.argv[4]).resolve()
out.mkdir(parents=True, exist_ok=True)
base = "http://127.0.0.1:18766"
result = {"checks": [], "assets": {}, "external": [], "errors": []}
with sqlite3.connect(f"file:{db_path.resolve()}?mode=ro", uri=True) as db:
    assert db.execute("select count(*) from school_groups").fetchone()[0] == 0
    assert db.execute("select count(*) from schools").fetchone()[0] == 3
    b_student = db.execute("select id from students where student_number='QA-B-1'").fetchone()[0]

def passed(label):
    result["checks"].append(label)

with (out / "server.log").open("w") as log:
    server = subprocess.Popen(
        [sys.argv[2], "-S", "127.0.0.1:18766", str(app / "vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php")],
        cwd=app / "public", stdout=log, stderr=log,
    )
    try:
        for _ in range(30):
            try:
                with urllib.request.urlopen(base + "/login", timeout=2) as r:
                    assert r.status == 200
                break
            except Exception:
                time.sleep(.2)
        else:
            raise RuntimeError("Local test server unavailable")
        with sync_playwright() as p:
            browser = p.chromium.launch(executable_path=sys.argv[3], headless=True, args=["--no-sandbox"])
            def login(email, dashboard):
                context = browser.new_context(viewport={"width": 1440, "height": 900})
                def route(request):
                    if request.request.url.startswith(base + "/"):
                        request.continue_()
                    else:
                        result["external"].append(urlparse(request.request.url).netloc)
                        request.abort()
                context.route("**/*", route)
                page = context.new_page()
                page.set_default_timeout(6000)
                page.on("pageerror", lambda e: result["errors"].append(str(e)[:220]))
                def response(r):
                    path = urlparse(r.url).path
                    if path.startswith("/build/"):
                        result["assets"][path] = r.status
                page.on("response", response)
                page.goto(base + "/login", wait_until="networkidle")
                page.locator("#email").fill(email)
                page.locator("#password").fill(os.environ["QA_PASSWORD"])
                page.get_by_role("button", name="Sign In").click()
                page.wait_for_url(base + dashboard)
                return context, page
            def go(page, path, status=200):
                response = page.goto(base + path, wait_until="networkidle")
                assert response.status == status, (path, response.status, status)
            platform_c, platform = login("platform@example.test", "/super-admin")
            a_c, a = login("admina@example.test", "/school-admin")
            b_c, b = login("adminb@example.test", "/school-admin")
            c_c, c = login("adminc@example.test", "/school-admin")
            passed("Four separate synthetic role/campus sessions")
            go(platform, "/school-groups")
            platform.get_by_label("Group name").fill("QA Education Group")
            platform.get_by_label("Unique group code").fill("QA-AB")
            platform.get_by_role("button", name="Create", exact=True).click()
            platform.wait_for_url("**/school-groups/*")
            group_path = urlparse(platform.url).path
            assert platform.get_by_role("heading", name="QA Education Group").count() == 1
            for code in ("A", "B"):
                platform.get_by_label("Available school").select_option(label=f"QA Campus {code} (QA-{code})")
                platform.get_by_role("button", name="Link school").click()
                platform.wait_for_load_state("networkidle")
            passed("Platform creates group and links A/B via forms")
            go(a, group_path, 404)
            go(b, group_path, 404)
            go(c, group_path, 404)
            passed("No ungranted branch can access consolidated overview")
            manager = platform.get_by_label("Eligible administrator")
            label = manager.locator("option").all_text_contents()
            chosen = next(x for x in label if "QA Campus A Admin" in x)
            assert all("QA Campus C Admin" not in x for x in label)
            manager.select_option(label=chosen)
            platform.get_by_role("button", name="Grant group summary access").click()
            platform.wait_for_load_state("networkidle")
            go(a, group_path)
            rows = a.locator("main table tbody tr").all()
            assert len(rows) == 2, len(rows)
            observed = {r.locator("td").nth(0).inner_text(): r.locator("td").nth(3).inner_text() for r in rows}
            assert observed == {"QA Campus A": "1", "QA Campus B": "2"}, observed
            assert a.get_by_test_id("linked-branches").inner_text() == "2"
            assert a.get_by_test_id("accessible-branches").inner_text() == "2"
            assert a.get_by_test_id("visible-students").inner_text() == "3"
            body = a.locator("main").inner_text()
            assert "QA Campus C" not in body and "Synthetic B Pupil" not in body
            assert a.get_by_role("button", name="Grant group summary access").count() == 0
            a.screenshot(path=str(out / "group-owner-summary.png"), full_page=True)
            passed("Granted A administrator sees exact A=1/B=2 counts and no C or private pupils")
            go(b, group_path, 404)
            go(c, group_path, 404)
            go(a, "/student/students")
            text_a = a.locator("main").inner_text()
            assert "Synthetic A Pupil 1" in text_a and "Synthetic B Pupil" not in text_a and "Synthetic C Pupil" not in text_a
            go(b, "/student/students")
            text_b = b.locator("main").inner_text()
            assert "Synthetic B Pupil 1" in text_b and "Synthetic B Pupil 2" in text_b and "Synthetic A Pupil" not in text_b
            go(a, f"/student/students/{b_student}/edit", 403)
            passed("Ordinary A/B student records remain separate; direct other-campus editing forbidden")
            go(platform, group_path)
            platform.get_by_role("button", name="Revoke access").click()
            platform.wait_for_load_state("networkidle")
            go(a, group_path, 404)
            go(a, "/school-groups")
            assert "No approved group access" in a.locator("main").inner_text()
            passed("Revocation removes existing signed-in manager access immediately")
            assert not result["errors"] and not result["external"], result
            assert len(result["assets"]) >= 3 and all(v == 200 for v in result["assets"].values()), result["assets"]
            passed("Local Vite CSS/JS/fonts served without external requests or JS errors")
            for ctx in (platform_c, a_c, b_c, c_c):
                ctx.close()
            browser.close()
        with sqlite3.connect(f"file:{db_path.resolve()}?mode=ro", uri=True) as db:
            assert db.execute("select count(*) from school_group_branches").fetchone()[0] == 2
            assert db.execute("select count(*) from school_group_managers").fetchone()[0] == 0
            assert db.execute("select count(*) from activity_logs where action like 'school_group.%'").fetchone()[0] == 5
        passed("Two branch links, zero remaining grants and five audit records persisted")
    finally:
        server.terminate()
        server.wait(timeout=15)
        (out / "result.json").write_text(json.dumps(result, indent=2))
print(json.dumps(result, indent=2))
