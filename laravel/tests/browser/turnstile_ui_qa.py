import base64, os, sys, subprocess, tempfile, time, urllib.request, secrets, socket
from playwright.sync_api import sync_playwright
from pathlib import Path

root=Path(__file__).resolve().parents[2]
if (root/'.env').exists() or (root/'bootstrap/cache/config.php').exists():
    raise SystemExit('Run only in a disposable code-only copy without existing environment or cached config.')
with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as listener:
    listener.bind(('127.0.0.1', 0))
    port=listener.getsockname()[1]
base=f"http://127.0.0.1:{port}"
php=sys.argv[1]
fixture_js="""window.turnstile={
render(mount, opts){window.syntheticOpts=opts;const input=document.createElement('input');input.type='hidden';input.name='cf-turnstile-response';mount.append(input);window.syntheticInput=input;return 'fixture-widget';},
reset(id){window.syntheticInput.value='';window.syntheticResets=(window.syntheticResets||0)+1}
}; window.academicsTurnstileReady();"""
# All provider calls are intercepted in browser only, against the local synthetic app.
# No provider Siteverify request is made, and valid-looking local test POSTs are aborted.
def run(browser):
    context=browser.new_context(viewport={"width":390,"height":844})
    submissions=[]
    external=[]
    fixture_requests=0
    fail_provider=False
    def route(r):
        nonlocal fixture_requests
        url=r.request.url
        if url.startswith(base):
            if r.request.method=="POST":
                submissions.append(url)
                r.abort()
            else: r.continue_()
        elif url.startswith("https://challenges.cloudflare.com/turnstile/v0/api.js"):
            fixture_requests+=1
            if fail_provider: r.abort()
            else:
                time.sleep(.3)
                r.fulfill(status=200,content_type="application/javascript",body=fixture_js)
        else:
            external.append(url)
            r.abort()
    context.route("**/*",route)
    result=[]
    for pagepath in ["/login","/contact"]:
        page=context.new_page()
        page.goto(base+pagepath, wait_until="domcontentloaded")
        st=page.locator("[data-verification-status]")
        retry=page.locator("[data-verification-retry]")
        assert st.count()==1, (pagepath,page.title(),page.locator("body").inner_text()[:300]); assert st.get_attribute("role")=="status"
        assert st.inner_text()=="Human verification is in progress…",(pagepath,st.inner_text())
        assert not retry.is_visible()
        if pagepath=="/login":
            fields={"#email":"synthetic@example.test","#password":"SyntheticFixtureOnly123"}
        else:
            fields={"#c_name":"Synthetic contact","#c_email":"synthetic@example.test","#c_subject":"Local test only","#c_message":"Synthetic long contact form that should never leave the private test."}
        for selector,value in fields.items(): page.locator(selector).fill(value)
        count=len(submissions)
        page.locator("form").filter(has=st).evaluate("(form)=>form.requestSubmit()")
        page.wait_for_timeout(150)
        assert len(submissions)==count
        result.append(pagepath+" pending submit blocked")
        for callback,expected in [("error-callback","could not finish"),("expired-callback","expired"),("timeout-callback","timed out"),("unsupported-callback","does not support")]:
            page.evaluate(f"window.syntheticOpts['{callback}']('fixture')")
            assert expected in st.inner_text(),(callback,st.inner_text())
            assert retry.is_visible()
            page.locator("form").filter(has=st).evaluate("(form)=>form.requestSubmit()")
            page.wait_for_timeout(50)
            assert len(submissions)==count
            retry.click()
            for selector,value in fields.items(): assert page.locator(selector).input_value()==value
            assert st.inner_text()=="Human verification is in progress…"
        assert page.evaluate("window.syntheticResets")==4
        page.evaluate("window.syntheticInput.value='synthetic-local-only'; window.syntheticOpts.callback('synthetic-local-only')")
        assert "complete" in st.inner_text()
        assert not retry.is_visible()
        # A successful callback with no provider response input must not submit.
        page.evaluate("window.syntheticInput.value=''")
        page.locator("form").filter(has=st).evaluate("(form)=>form.requestSubmit()")
        page.wait_for_timeout(50)
        assert len(submissions)==count
        # Valid callback plus populated fixture response permits the browser submit event,
        # but capture and stop it locally before any request leaves the browser.
        page.evaluate("window.syntheticInput.value='synthetic-local-only'; window.syntheticOpts.callback('synthetic-local-only')")
        allowed=page.locator("form").filter(has=st).evaluate("""(form) => {
          const event = new Event('submit', {cancelable: true, bubbles: true});
          return form.dispatchEvent(event);
        }""")
        assert allowed
        page.evaluate("window.syntheticOpts['expired-callback']()")
        denied=page.locator("form").filter(has=st).evaluate("""(form) => {
          const event = new Event('submit', {cancelable: true, bubbles: true});
          return form.dispatchEvent(event);
        }""")
        assert not denied
        result.append(pagepath+" expiry/timeout/failure/unsupported, retry, preserved inputs, and token-dependent submit guard PASS")
        page.close()
    # Initial API script network failure and a manual retry (no form reload).
    fail_provider=True
    page=context.new_page()
    page.goto(base+"/contact",wait_until="domcontentloaded")
    st=page.locator("[data-verification-status]")
    retry=page.locator("[data-verification-retry]")
    retry.wait_for(state="visible", timeout=18000)
    assert "could not finish" in st.inner_text()
    page.locator("#c_message").fill("Preserve this local-only draft while retrying")
    fail_provider=False
    retry.click()
    page.wait_for_function("Boolean(window.syntheticOpts)")
    assert "in progress" in st.inner_text()
    assert page.locator("#c_message").input_value()=="Preserve this local-only draft while retrying"
    assert not submissions
    result.append("contact initial provider load failure/manual retry PASS")
    context.close()
    for item in result: print(item,flush=True)
    print(f"Provider fixture loads: {fixture_requests}; attempted POSTs: {len(submissions)}; all unrelated requests blocked",flush=True)

fixture_dir=tempfile.TemporaryDirectory(prefix="academics-turnstile-fixture-")
fixture_db=Path(fixture_dir.name)/"fixture.sqlite"
fixture_db.touch()
env={k:v for k,v in os.environ.items() if k in {"PATH","HOME","LANG","LC_ALL","LD_LIBRARY_PATH","TMPDIR"}}
env.update({"APP_ENV":"testing","APP_URL":base,"APP_DEBUG":"false","DB_CONNECTION":"sqlite","DB_DATABASE":str(fixture_db),"DB_URL":"","APP_KEY":"base64:"+base64.b64encode(secrets.token_bytes(32)).decode(),"SESSION_DRIVER":"file","CACHE_STORE":"array","QUEUE_CONNECTION":"sync","MAIL_MAILER":"array","ACADEMICS_DEMO_MODE":"true","CLERK_ENABLED":"false","TURNSTILE_ENABLED":"true","TURNSTILE_HOSTNAME":"127.0.0.1","TURNSTILE_SITE_KEY":"fixture_widget_sitekey_1234","TURNSTILE_SECRET":"fixture_widget_secret_1234"})
subprocess.run([php,"artisan","migrate","--force","--no-interaction","--no-ansi"], cwd=root, env=env, stdout=subprocess.DEVNULL, check=True)
with (Path(fixture_dir.name)/"server.log").open("w") as log:
    p=subprocess.Popen([php,"-S",f"127.0.0.1:{port}","-t",str(root/"public"),str(root/"vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php")],cwd=root/"public",env=env,stdout=log,stderr=log)
    try:
        for i in range(30):
            if p.poll() is not None: raise RuntimeError("local fixture server exited")
            try:
                with urllib.request.urlopen(base+"/login",timeout=1) as response: assert response.status==200; body=response.read().decode(); assert "data-verification-status" in body and "fixture_widget_sitekey_1234" in body; print("Verified isolated login markup", flush=True)
                break
            except Exception: time.sleep(.25)
        else: raise RuntimeError("local fixture server unavailable")
        with sync_playwright() as playwright:
            browser=playwright.chromium.launch(executable_path=os.environ["ACADEMICS_TEST_CHROMIUM"],headless=True,args=["--no-sandbox","--disable-dev-shm-usage"])
            try: run(browser)
            finally: browser.close()
    finally:
        p.terminate()
        p.wait(timeout=10)
        fixture_dir.cleanup()
