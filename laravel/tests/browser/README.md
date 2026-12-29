# Local role browser QA (no production)

Requires Python Playwright, an installed Chromium/headless-shell executable, PHP and built Vite assets. Use a fresh disposable folder outside the repository, a new empty file named qa.sqlite, and a locally generated secret key and strong random synthetic password held only in environment variables. Never use the application's production .env or database.

Set APP_ENV=testing, APP_DEBUG=false, APP_URL=http://127.0.0.1:18765, DB_CONNECTION=sqlite, DB_DATABASE=/absolute/disposable/folder/qa.sqlite, SESSION_DRIVER=database, CACHE_STORE=array, MAIL_MAILER=array, QUEUE_CONNECTION=sync, APP_KEY (new random), QA_PASSWORD (new random). Build assets and run php artisan migrate on that empty DB. Run php tests/browser/seed.php /absolute/laravel/path, then python tests/browser/qa.py /absolute/laravel/path /path/to/php /path/to/chromium /absolute/disposable/output.

The suite starts and stops a loopback-only server, blocks all external browser requests, checks 11 synthetic accounts (10 distinct dashboards plus admin alias), public pages, rendered internal navigation, mobile sidebar and three selected actions. The student task action changes synthetic data; use a new disposable DB for every full run. Output includes screenshots and JSON. No credentials, tokens, DB, generated build or screenshots belong in Git.

## School-owner multi-campus acceptance

Use a separate new empty `qa.sqlite` and the same disposable environment requirements, except APP_URL=http://127.0.0.1:18766. Run migrations, then `php tests/browser/group_seed.php /absolute/laravel/path` and `python tests/browser/group_qa.py /absolute/laravel/path /path/to/php /path/to/chromium /absolute/disposable/output`. Do not run this on the general role fixture. The group test uses three synthetic schools and four separate sessions. It creates the group through the platform UI, links two branches, grants and revokes a school administrator, checks exact counts and denied access, audits persistent grants and verifies local Vite CSS/JS/fonts. The resulting screenshot uses fictional data only.

## Daily operations acceptance

Use a fresh empty `qa.sqlite` with the standard synthetic `seed.php` fixture, APP_URL=http://127.0.0.1:18767 and the same disposable-only environment settings. Run `python tests/browser/daily_qa.py /absolute/laravel/path /path/to/php /path/to/chromium /absolute/disposable/output`. It schedules a course, checks the teacher/student/parent read-only views, submits linked-child leave as a parent, approves as principal, checks updated parent/student status and cancels the slot without deleting history. Do not reuse the mutated fixture.

## Campus notices and personal notification acceptance

With a fresh empty `qa.sqlite`, standard synthetic `seed.php`, APP_URL=http://127.0.0.1:18768 and the same disposable-only configuration, run `python tests/browser/communication_qa.py /absolute/laravel/path /path/to/php /path/to/chromium /absolute/disposable/output`. The school admin publishes a fictional parent-only notice, parent sees the dashboard banner, student does not, parent exercises read/unread/read-all without modifying student's inbox, then admin revokes the notice and parent's existing session no longer shows it. No actual broadcast or real school records.

## HR organization acceptance

Prepare another fresh standard synthetic fixture, APP_URL=http://127.0.0.1:18769, and run `python tests/browser/hr_qa.py /absolute/laravel/path /path/to/php /path/to/chromium /absolute/disposable/output`. HR creates a campus department/designation, assigns an existing staff account, archives catalog entries without erasing the employee profile, explicitly clears the assignment and marks the employee terminated while preserving history. No real staff information.
