# Isolated local QA accounts

Do not use the hosted demo, production accounts, or a customer database for fixture tests.

Use a disposable loopback database and explicit test environment:
- APP_ENV=test
- DB_HOST=127.0.0.1
- DB_NAME_TEST and FIXTURE_DB_ALLOWLIST set to the same disposable database
- ACADEMICS_BASE / APP_BASE_URL pointing to the loopback fixture HTTP server.

Set the following environment variables to your **synthetic-only** account values for the relevant test roles: ACADEMICS_QA_<ROLE>_EMAIL and ACADEMICS_QA_<ROLE>_PASSWORD.
Role names: ADMIN, SCHOOL_ADMIN, TEACHER, STUDENT, PARENT, PRINCIPAL, ACCOUNTANT, HR_MANAGER, LIBRARIAN, TRANSPORT_MANAGER. These must match the disposable database's fixtures. No deployed credentials are part of these settings.

For Laravel's local/testing DatabaseSeeder, generate two distinct random strings of at least 16 characters and securely set ACADEMICS_FIXTURE_OWNER_PASSWORD and ACADEMICS_FIXTURE_ROLE_PASSWORD for the invocation. Do not reuse hosting/demo credentials. The seeder rejects non-local/testing environments and missing or equal passwords. Keep credential values outside Git.

The QA scripts refuse external/non-test environments before application DB bootstrap. Missing credentials are a test setup failure, not a PASS.
