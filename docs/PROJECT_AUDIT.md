# EPay Project Audit

Audit date: 2026-11-27
Repository: `enockomato9-coder/EPay`
Branch: `epay-completion`

## Architecture

EPay remains a native PHP 8.2+ / PDO / MariaDB application. `public/index.php`
is the front controller, `app/Core/Router.php` dispatches exact routes, and the
numbered SQL migrations define the schema. Private student documents are kept
under `storage/private/uploads/`, outside the public document root. This is an
academic demonstration prototype, not a deployed government service; it does
not transfer funds.

## Implemented workflows

- Student registration, login, profile and location updates, matching
  programmes, application submission, status history and owner-only document
  access.
- Reviewer stage assignments, assigned queues, review records, recommendations,
  history and assignment-authorized document downloads.
- Administrator programme, period, eligibility, budget and required-document
  configuration; reviewer assignment; application decisions; allocation
  records; and database-backed reports.
- System administrator user search, account creation and updates, forced
  password changes, audit/security views, application oversight, and non-secret
  settings.
- User-scoped notifications for submissions, reviews, decisions and allocations;
  notifications can be marked read with CSRF protection.
- Purple, white and gold application styling; desktop sidebar collapse,
  mobile drawer, overlay and keyboard controls.
- Apache front-controller rewrite rules in `public/.htaccess`. In Codespaces,
  the PHP development server must use `-t public`.

## Environment and database verification

- PHP CLI 8.3.33; loaded config `/opt/php/8.3.33/ini/php.ini`.
- The host already had the PHP 8.3 MySQL extension package. The matching
  `pdo_mysql.so` was enabled for this PHP ABI, and `php -m` showed both `PDO`
  and `pdo_mysql`.
- An actual PHP PDO connection succeeded against an isolated MariaDB 10.11.14
  instance on port 3307.
- Migrations 01 through 09 were applied in order to a freshly created,
  disposable `epay_test` database. The fictional `database/seed_demo.sql` data
  loaded successfully.
- Schema inspection found 18 tables, 29 foreign keys, both new budget columns,
  and the expected application/status indexes. The migration runner was also
  run in dry-run mode after schema application.
- Test accounts were fictional seed accounts with disposable test passwords.
  `.env` is ignored and was not committed.

## HTTP and workflow test results

Using `php -S 0.0.0.0:8000 -t public`, the app returned 200 for `/login`,
`/register`, the CSS assets and authenticated role pages; `/` redirected to
`/login`; an unknown route returned 404; and an unauthenticated administrator
request redirected to login. The initial port 8000 404 was because no web server
was listening. Once started with the correct document root, local HTTP routes
responded normally.

Across the workflow and focused follow-up HTTP checks, 67 assertions passed.
Four final administrator input-validation assertions and three uniqueness
checks also passed, bringing the documented total to 74:

- Registration, login, profile updates, location-matched programme discovery,
  programme details, application submission and tracking.
- Valid PDF upload, student-owned download, no public static access to private
  storage, and rejection of other students' application/document requests.
- Assigned reviewer access, document download, recommendation, and denial of
  an unassigned reviewer's access.
- Administrator decision, allocation, programme creation and editing, period
  creation and editing, document-requirement creation and editing, reviewer
  assignment and reports.
- System administrator search/filter, account details, oversight/audit/settings
  routes, account creation, one-time temporary password, forced password
  change, account role update and non-secret setting creation.
- Workflow notifications, mark-read, invalid CSRF rejection, cross-account
  notification denial, logout/session termination, impossible date rejection,
  and protection against changing the geographic scope of a programme with
  existing applications.
- Malformed programme, period and document-requirement IDs are rejected, and a
  document requirement cannot reference a nonexistent programme.
- Duplicate programme, period and document-requirement inserts return conflict
  responses instead of generic server errors.
- Database records confirmed the submitted → recommended → approved → allocated
  history, associated review and audit events, and four notification records.

An initial integration attempt exposed a null-reference TypeError when first
opening a student's profile. Location loading was changed to return initialized
arrays; the subsequent profile and application workflow checks passed. One
early system-user test assertion expected usernames to be displayed in the
table; it was corrected to check the displayed full name. The system-user
filtering and remaining checks then passed.

The Codespaces forwarded port hostname redirected the unauthenticated shell
request to the GitHub Codespaces sign-in page. The application itself was
verified locally on the forwarded listener. Browser automation was unavailable
(no browser executable or Playwright/Puppeteer package was installed), so no
visual screenshot or mobile-device rendering test is claimed.

Changed PHP files passed `php -l`; `database/migrate.php --dry-run` validated
migrations 01 through 09; and `git diff --check` passed.

## Remaining constraints

- Corrections and resubmission for `incomplete` or `returned` applications are
  not implemented.
- Appeals, support and email/push delivery are not implemented. Notifications
  are in-app only.
- Administrator access is role-wide: the schema has reviewer-stage assignments
  but no administrator county/constituency scope assignment. County-specific
  administrator authorization must be added before production use.
- Reviewer workflow supports one active reviewer per stage; consensus review
  is not implemented. The administrator records a decision after reviewer
  recommendations.
- Only fictional seed geographic data is supplied. Production-scale jurisdiction
  data is not included; demo geographies are not official administrative data.
- Non-student profile editing, failed-login event monitoring, password recovery,
  and a granular role-permission matrix are not implemented.
- Browser-level responsive checks were not available. Manual sidebar
  interaction and XAMPP/Apache behavior still need visual confirmation.
- This verification used a disposable local MariaDB instance, not XAMPP or a
  production database.

## Handover

See the README's **Local XAMPP handover** section and `database/README.md` for
the exact database setup, migration, seed and first-system-administrator steps.
Never apply migrations to an important existing database without a verified
backup and migration-history review.

## Follow-up completion work (2026-11-30)

- Added migration 11 to add `application_progress.draft_data`; migration 10
  created the progress table but did not include this column even though the
  draft controller depended on it.
- Implemented final student submission with server-side validation, county /
  constituency / ward relationship validation, required-document checks,
  versioned submission snapshot, status history, audit logging, and student /
  assigned-reviewer notifications.
- Enabled secure document upload and replacement from draft save and final
  submission. Files are stored outside the public directory with randomized
  names and server-detected MIME checks.
- Restored saved values and existing upload indicators when reopening a draft.
- `php -l` passed for all PHP files under `app/` and `database/`.
- `php database/migrate.php --dry-run` validated migrations 01 through 11.
- `git diff --check` passed.
- This Codespace's PHP runtime lacks `pdo_mysql`, and no configured disposable
  database connection was available. Database migration application and
  database-backed/browser end-to-end tests were therefore not run for this
  follow-up.
