"""Synthetic school HR catalog and employee acceptance through actual forms."""
import json, os, subprocess, sys, time, urllib.request
from pathlib import Path
from playwright.sync_api import sync_playwright

if len(sys.argv) != 5:
    raise SystemExit("Usage: hr_qa.py <laravel-dir> <php> <chromium> <disposable-output-dir>")
db = Path(os.environ.get("DB_DATABASE", ""))
if (os.environ.get("APP_ENV") != "testing" or os.environ.get("DB_CONNECTION") != "sqlite" or
        db.name != "qa.sqlite" or not db.is_file() or not os.environ.get("QA_PASSWORD")):
    raise SystemExit("Only a deliberately prepared disposable QA SQLite fixture is allowed")
app, output = Path(sys.argv[1]).resolve(), Path(sys.argv[4]).resolve()
output.mkdir(parents=True, exist_ok=True)
base = "http://127.0.0.1:18769"
result = {"checks": [], "external": [], "errors": []}
with (output / "server.log").open("w") as log:
    server = subprocess.Popen([sys.argv[2], "-S", "127.0.0.1:18769", str(app / "vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php")], cwd=app/"public", stdout=log, stderr=log)
    try:
        for _ in range(30):
            try:
                with urllib.request.urlopen(base+"/login", timeout=2) as response:
                    assert response.status == 200
                break
            except Exception:
                time.sleep(.2)
        else: raise RuntimeError("Loopback server unavailable")
        with sync_playwright() as p:
            browser = p.chromium.launch(executable_path=sys.argv[3], headless=True, args=["--no-sandbox"])
            context = browser.new_context(viewport={"width":1440,"height":900})
            def route(request):
                if request.request.url.startswith(base+"/"):request.continue_()
                else:
                    result["external"].append(request.request.url)
                    request.abort()
            context.route("**/*", route)
            page = context.new_page()
            page.set_default_timeout(6000)
            page.on("pageerror",lambda e:result["errors"].append(str(e)[:200]))
            def visit(path):
                response=page.goto(base+path,wait_until="networkidle")
                assert response.status==200,(path,response.status)
            visit("/login")
            page.locator("#email").fill("hr_manager@example.test")
            page.locator("#password").fill(os.environ["QA_PASSWORD"])
            page.get_by_role("button",name="Sign In").click()
            page.wait_for_url(base+"/hr")
            visit("/hr/organization")
            page.get_by_label("Department name",exact=True).fill("QA Teaching Department")
            page.get_by_label("Code (optional)").fill("QAT")
            page.get_by_role("button",name="Create department").click()
            page.wait_for_load_state("networkidle")
            page.get_by_label("Designation title").fill("QA Class Teacher")
            page.get_by_label("Department (optional)").select_option(label="QA Teaching Department")
            page.get_by_role("button",name="Create designation").click()
            page.wait_for_load_state("networkidle")
            assert page.get_by_text("QA Class Teacher",exact=False).count()>0
            result["checks"].append("HR creates school department and designation through actual forms.")
            visit("/hr/employees/create")
            page.get_by_label("Staff account").select_option(label="QA teacher (teacher)")
            page.get_by_label("Employee number").fill("QA-EMP-001")
            page.get_by_label("Department",exact=True).select_option(label="QA Teaching Department")
            page.get_by_label("Designation",exact=True).select_option(label="QA Class Teacher")
            page.get_by_role("button",name="Save Employee").click()
            page.wait_for_load_state("networkidle")
            assert "QA-EMP-001" in page.locator("main").inner_text()
            page.screenshot(path=str(output/"hr-employee.png"),full_page=True)
            result["checks"].append("Employee assignment persists with real campus catalog values.")
            visit("/hr/organization")
            designation = page.locator("details").filter(has_text="QA Class Teacher")
            designation.locator("summary").click()
            designation.get_by_role("button",name="Archive designation").click()
            page.wait_for_load_state("networkidle")
            department=page.locator("details").filter(has=page.locator("summary").filter(has_text="QA Teaching Department").filter(has_not_text="QA Class Teacher"))
            department.locator("summary").click()
            department.get_by_role("button",name="Archive department").click()
            page.wait_for_load_state("networkidle")
            visit("/hr/employees")
            assert "QA Class Teacher" in page.locator("main").inner_text()
            page.get_by_role("link",name="Edit").click()
            page.wait_for_load_state("networkidle")
            assert "QA Teaching Department (archived)" in page.get_by_label("Department",exact=True).inner_text()
            page.get_by_label("Department",exact=True).select_option("")
            page.get_by_label("Designation",exact=True).select_option("")
            page.get_by_role("button",name="Update Employee").click()
            page.wait_for_load_state("networkidle")
            assert "QA-EMP-001" in page.locator("main").inner_text()
            assert "QA Class Teacher" not in page.locator("main").inner_text()
            result["checks"].append("Archived catalog history retained; explicit clear assignment saves correctly.")
            page.on("dialog",lambda d:d.accept())
            page.get_by_role("button",name="Mark terminated").click()
            page.wait_for_load_state("networkidle")
            assert "Terminated" in page.locator("main").inner_text()
            assert "QA-EMP-001" in page.locator("main").inner_text()
            result["checks"].append("Termination retains employee record rather than deleting history.")
            assert not result["external"] and not result["errors"],result
            context.close();browser.close()
    finally:
        server.terminate();server.wait(timeout=15)
        (output/"result.json").write_text(json.dumps(result,indent=2))
print(json.dumps(result,indent=2))
