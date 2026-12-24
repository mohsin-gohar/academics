# Local role browser QA (no production)

Requires Python Playwright, an installed Chromium/headless-shell executable, PHP and built Vite assets. Use a fresh disposable folder outside the repository, a new empty file named qa.sqlite, and a locally generated secret key and strong random synthetic password held only in environment variables. Never use the application's production .env or database.

Set APP_ENV=testing, APP_DEBUG=false, APP_URL=http://127.0.0.1:18765, DB_CONNECTION=sqlite, DB_DATABASE=/absolute/disposable/folder/qa.sqlite, SESSION_DRIVER=database, CACHE_STORE=array, MAIL_MAILER=array, QUEUE_CONNECTION=sync, APP_KEY (new random), QA_PASSWORD (new random). Build assets and run php artisan migrate on that empty DB. Run php tests/browser/seed.php /absolute/laravel/path, then python tests/browser/qa.py /absolute/laravel/path /path/to/php /path/to/chromium /absolute/disposable/output.

The suite starts and stops a loopback-only server, blocks all external browser requests, checks 11 synthetic accounts (10 distinct dashboards plus admin alias), public pages, rendered internal navigation, mobile sidebar and three selected actions. The student task action changes synthetic data; use a new disposable DB for every full run. Output includes screenshots and JSON. No credentials, tokens, DB, generated build or screenshots belong in Git.
