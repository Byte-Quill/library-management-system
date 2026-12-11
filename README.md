# Digital Library Management System

Lightweight, server-rendered library management software for physical books, designed for PHP 8.x, MySQL/MariaDB, and InfinityFree shared hosting.

![Public catalog](docs/screenshots/catalog.png)

## Screenshots

Desktop captures at 1280px, mobile previews at 360px. All pages below are live screenshots of this build.

### Public and account pages

| Catalog | Book detail |
| --- | --- |
| <img src="docs/screenshots/catalog.png" width="420" alt="Public catalog with search, availability filter, and book cards"> | <img src="docs/screenshots/book-detail.png" width="420" alt="Book detail page with metadata and borrow or reserve actions"> |
| **Login** | **Register** |
| <img src="docs/screenshots/login.png" width="420" alt="Login form in a centered card"> | <img src="docs/screenshots/register.png" width="420" alt="Registration form"> |
| **Forgot password** | **404 page** |
| <img src="docs/screenshots/forgot-password.png" width="420" alt="Forgot password form"> | <img src="docs/screenshots/not-found.png" width="420" alt="404 page not found"> |

### Member pages

| My loans | My reservations |
| --- | --- |
| <img src="docs/screenshots/my-loans.png" width="420" alt="Member loans page with borrow by accession number and available copies"> | <img src="docs/screenshots/my-reservations.png" width="420" alt="Member reservations page"> |

### Staff and administrator pages

| Dashboard | Returns desk |
| --- | --- |
| <img src="docs/screenshots/dashboard.png" width="420" alt="Staff dashboard statistics"> | <img src="docs/screenshots/returns.png" width="420" alt="Returns desk with scanned return, loan search, issue form, active loans, and outstanding fines"> |
| **Reservation queue** | **Manage books** |
| <img src="docs/screenshots/reservation-queue.png" width="420" alt="Librarian reservation queue"> | <img src="docs/screenshots/manage-books.png" width="420" alt="Book management form and book list"> |
| **Manage copies** | **Manage categories** |
| <img src="docs/screenshots/manage-copies.png" width="420" alt="Physical copies management"> | <img src="docs/screenshots/manage-categories.png" width="420" alt="Category management with rename and archive actions"> |
| **Manage authors** | **Manage members** |
| <img src="docs/screenshots/manage-authors.png" width="420" alt="Author management"> | <img src="docs/screenshots/manage-members.png" width="420" alt="Member management with suspend and reactivate actions"> |
| **Audit log** | **Profile** |
| <img src="docs/screenshots/audit-log.png" width="420" alt="Administrator audit log"> | <img src="docs/screenshots/profile.png" width="420" alt="Profile settings with optional password change"> |

### Legal pages

| Privacy policy | Terms of use |
| --- | --- |
| <img src="docs/screenshots/privacy-policy.png" width="420" alt="Privacy policy"> | <img src="docs/screenshots/terms.png" width="420" alt="Terms of use"> |
| **Contact** | **Accessibility** |
| <img src="docs/screenshots/contact.png" width="420" alt="Contact page"> | <img src="docs/screenshots/accessibility.png" width="420" alt="Accessibility statement"> |

### Mobile previews (360px)

| Catalog | Login | Dashboard |
| --- | --- | --- |
| <img src="docs/screenshots/catalog-mobile.png" width="180" alt="Catalog on a phone"> | <img src="docs/screenshots/login-mobile.png" width="180" alt="Login on a phone"> | <img src="docs/screenshots/dashboard-mobile.png" width="180" alt="Staff dashboard on a phone with scrollable navigation"> |
| **Manage books** | **My loans** | |
| <img src="docs/screenshots/manage-books-mobile.png" width="180" alt="Manage books form on a phone"> | <img src="docs/screenshots/my-loans-mobile.png" width="180" alt="Member loans on a phone"> | |

## Status

Implemented foundation:

- Public catalog search, availability filtering, and pagination
- Registration, login, logout, password hashing, and secure sessions
- Role middleware for members, librarians, and administrators
- Category and author management with archive behavior
- Book management and physical-copy status management
- Borrowing, returns, due dates, and configurable overdue fines
- Reservation queues, cancellation, expiration, and ready-state promotion
- Profile updates with optional password changes
- Role-aware member and staff dashboard statistics
- Administrator audit-log viewing with pagination
- CSRF protection, output escaping, security headers, and production error handling
- PDO prepared statements and a normalized circulation schema
- PSR-4 autoloading (`App\` → `src/`) with a zero-dependency fallback loader and no runtime dependencies
- Responsive mobile-first UI: scrollable navigation, 44px tap targets, visible focus, skip link, shared footer, confirmation dialogs for destructive actions (progressive enhancement; everything works without JavaScript)
- Smoke tests and a database integration suite (see Testing and Checks)

## Technology Stack

| Layer | Choice |
| --- | --- |
| Runtime | PHP 8.x with strict types |
| Database | MySQL 8+ or MariaDB with InnoDB |
| Data access | PDO, emulated prepares disabled |
| Server rendering | PHP templates and HTML5 |
| Styling | CSS3 design tokens, responsive layout, no CSS framework |
| Interaction | Vanilla JavaScript only when needed (`public/assets/app.js`: destructive-action confirmation, double-submit guard; no-JS fallback intact) |
| Icons | Allowlisted inline SVG helper, no icon dependency |
| Hosting | Apache-compatible InfinityFree shared hosting |
| Services | No Node.js, React, Vue, Laravel, Docker, Redis, WebSockets, workers, or daemons |

## Architecture

The application uses a small layered MVC-style structure without a framework:

```text
public/                         Web-accessible document root
  index.php                     Front controller: dispatches via the route table
  assets/                       CSS (app.css), JS (app.js), and browser assets
app/
  autoload.php                  Fallback PSR-4 loader (used when vendor/ is absent)
  bootstrap.php                 Configuration, sessions, headers, errors
  routes.php                    Declarative route table (path => handler)
  config/                       Environment and PDO configuration
  helpers/                      Stateless shared helpers (session/CSRF/icons)
  views/                        Escaped server-rendered templates
    partials/                   Shared layout head/header/footer partials
src/                            PSR-4 classes (App\ namespace, see composer.json)
  Controllers/                  HTTP input and view orchestration
  Middleware/                   Authentication and authorization boundaries
  Repositories/                 PDO repositories and query methods
  Services/                     Business rules and validation
  Support/                      Shared helpers (e.g. pagination)
database/                       Schema, seed, and numbered migrations
storage/
  logs/                         Internal logs; never public
  uploads/                      Validated covers; never executable
docs/screenshots/               README screenshots
tests/                          Smoke and database integration tests
```

### Request flow

1. Apache rewrites a request to `public/index.php`.
2. `app/bootstrap.php` loads configuration, secure sessions, error handling, headers, and the autoloader (`vendor/autoload.php` when Composer has been run, otherwise the fallback PSR-4 loader in `app/autoload.php`).
3. The front controller looks the path up in `app/routes.php` and invokes the matching handler, which constructs the required controller, service, and repository. Unknown paths render the 404 view.
4. Controllers validate request intent and delegate business rules to services.
5. Repositories execute prepared PDO queries.
6. Views escape dynamic output with `e()` and share the page shell through `views/partials/layout-top.php` and `layout-bottom.php`.

Keep SQL out of views, business rules out of templates, and authorization in middleware or services rather than in JavaScript.

## Installation

### Requirements

- PHP 8.1+ with PDO MySQL, sessions, fileinfo, and standard password/hash extensions
- Composer is optional: `composer install` generates `vendor/autoload.php`; without it the fallback loader resolves `App\` classes from `src/` directly (zero-dependency deploy)
- MySQL 8+ or MariaDB with InnoDB and foreign-key support
- Apache rewrite support for the included `.htaccess`

### Local setup

1. Copy `.env.example` to `.env`.
2. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` in `.env`, or set `DB_URL` directly.
3. Run the database bootstrap helper from the project root:

   ```sh
   bash scripts/setup-db.sh
   ```

   This creates the database if needed and imports both `database/001_schema.sql` and `database/002_seed.sql`.
   Then create the first administrator account (the seed contains roles only, no user):

   ```sh
   php scripts/create-admin.php
   ```

   The script prompts for name, email, and password (or reads `APP_ADMIN_NAME`, `APP_ADMIN_EMAIL`, and `APP_ADMIN_PASSWORD` from the environment) and refuses to run once an administrator exists. On hosts without CLI access (such as InfinityFree shared hosting), use `public/setup-first-admin.php` instead — see the InfinityFree Deployment section below.
4. Set `APP_ENV=development` only for local work.
5. Start the server from the project root:

   ```sh
   php -S localhost:8000 -t public
   ```

6. Open `http://localhost:8000`.

For a hosted database, set `DB_URL` directly or use the explicit `DB_*` settings. The configuration accepts either form.

The seed file contains only the initial role records; no administrator account is seeded. Create the first administrator with `php scripts/create-admin.php` (step 3 above) before production use.

## Configuration

All supported values are listed in `.env.example`:

- `APP_ENV`: `development` or `production`
- `APP_URL`: canonical application URL
- `DB_URL`, or `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`: database connection
- `DB_SSL_MODE`: MySQL TLS mode (`DISABLED`, `PREFERRED`, `REQUIRED`, `VERIFY_CA`, `VERIFY_IDENTITY`; also accepted as `?ssl-mode=` in `DB_URL`). Set `REQUIRED` on hosts that require MySQL over TLS, such as InfinityFree
- `SETUP_TOKEN`: one-time token for `public/setup-first-admin.php` on hosts without CLI access; remove after creating the first administrator
- `SESSION_TIMEOUT`, `SESSION_ABSOLUTE`: session inactivity and absolute lifetimes in seconds
- `TRUSTED_PROXIES`: comma-separated reverse-proxy IPs allowed to set `X-Forwarded-Proto` (empty when reached directly)
- `MAX_ACTIVE_LOANS`: member loan limit
- `LOAN_DAYS`: number of days a loan is issued for
- `MAX_RENEWALS`: maximum renewals per loan
- `OVERDUE_BLOCK_DAYS`: loans overdue by more than this many days block new borrowing (`0` = any overdue loan blocks)
- `LOST_LOAN_FEE`: flat fee assessed when a borrowed copy is marked lost
- `FINE_DAILY_RATE`, `FINE_GRACE_DAYS`, `FINE_MAX_AMOUNT`: configurable fine policy
- `UPLOAD_MAX_BYTES`: maximum cover upload size

Never commit `.env`, database credentials, private keys, or production logs. Production must disable display errors and use HTTPS.

## Security Guide

- Use PDO prepared statements for every dynamic value.
- Validate and normalize request input in services.
- Escape all output using `e()`.
- Require CSRF tokens for every state-changing form.
- Regenerate the session ID after successful authentication.
- Use `HttpOnly`, `SameSite=Lax`, and HTTPS-only cookies in HTTPS deployments.
- Enforce role and resource authorization on the server for every protected action.
- Use archive/status transitions when historical records depend on an entity.
- Store uploads outside executable paths, validate MIME and extension server-side, and generate filenames.
- Keep `.env`, `database`, `app`, and `storage` inaccessible from direct web requests where the host permits it.
- Review logs for operational failures without displaying stack traces to users.

## Database Guide

The schema separates a book title from its physical copies. Core relationships are:

- `roles` to `users`
- `categories` to `books`
- `books` to `book_authors` to `authors`
- `books` to `book_copies`
- `book_copies` to `loans`
- `books` to `reservations`
- `users` to loans, reservations, and audit records

Use transactions whenever an operation changes multiple records. Circulation must keep copy status and loan state consistent. Do not delete records referenced by historical loans or audit entries.

Schema changes after the initial install ship as numbered files in `database/` (`004_*.sql`, `005_*.sql`, …) and are never edited once released. Apply them to an existing database with `bash scripts/migrate-db.sh`; applied versions are recorded in the `schema_migrations` table so each migration runs exactly once. Fresh installs use `scripts/setup-db.sh`, which imports the current baseline (`001`–`003`).

All application timestamps are UTC: the PDO connection sets `time_zone = '+00:00'` (`app/config/database.php`), and `DATETIME` and `TIMESTAMP` columns are both read/written in that zone. When enabling this on an existing database, do it during a maintenance window — rows written before the change were recorded in the previous server timezone offset.

Reservation expiry and promotion run on a schedule, not on page views. Add a cron entry such as `*/5 * * * * php /path/to/project/scripts/tick.php` (adjust the path). Returns and reservation cancellations also trigger the same refresh inline.

## SVG Icons

Icons are provided by `app/helpers/icons.php` through an allowlist of known icon names. The helper returns fixed inline SVG markup with `aria-hidden="true"`; it does not accept arbitrary SVG input. Use icons for familiar controls such as logout, with visible text or an accessible label where the meaning is not obvious.

Do not paste untrusted SVG content into templates and do not use SVG as an upload format.

## Testing and Checks

Run PHP syntax checks from the project root:

```sh
find app public tests -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/smoke.php
git diff --check
```

`tests/smoke.php` needs no database. `tests/integration.php` exercises circulation flows (borrow, renew, return, fines, lost copies, suspension, password-reset tokens) against the database configured in `.env`: it creates its own fixtures and cleans them up, but do not run it against production data.

Before release, test authentication, authorization boundaries, CSRF, XSS, SQL injection, duplicate records, catalog search, transaction rollback, upload protections, error responses, and mobile/desktop layouts.

## InfinityFree Deployment

InfinityFree has no SSH or shell access, so the normal `setup-db.sh` / `create-admin.php` CLI flow does not apply there. Use the control panel instead:

### 1. Prepare the hosting account

1. Create a free account and add your domain, or use a free subdomain (`*.epizy.com`).
2. In the panel, open the SSL section and activate a certificate for the domain. Wait until it is reported active before forcing HTTPS (step 7).
3. Set the PHP version to **8.2 or newer** (panel PHP selector). This app needs PDO MySQL, mbstring, and fileinfo, which are enabled by default. To verify, temporarily upload a file `htdocs/info.php` containing `<?php phpinfo();`, open it, check the versions/extensions, then delete the file.
4. In **MySQL Databases**, create a database. Note the four values the panel shows:
   - MySQL hostname, for example `sql123.infinityfree.com`
   - Database name, for example `epiz_12345678_library`
   - Username, for example `epiz_12345678`
   - The database password you set

### 2. Upload the project

Zip the project contents **without** `.git/`, `audit/`, and your local `.env` (the server gets its own `.env` in step 3), then upload the zip via the panel File Manager into `htdocs/` and extract it there. `htdocs/` should then contain `.htaccess`, `app/`, `public/`, `src/`, `database/`, `scripts/`, `storage/`, and `docs/`. No Composer run is needed: the fallback autoloader resolves `App\` classes from `src/` directly.

(FTP with FileZilla into `htdocs/` works too, and is faster for the `docs/screenshots/` images.)

### 3. Create `.env` on the server

In the File Manager, create `htdocs/.env` with exactly these keys (the root `.htaccess` denies web access to `.env`):

```ini
APP_ENV=production
APP_URL=https://your-domain.example
DB_HOST=sql123.infinityfree.com
DB_PORT=3306
DB_NAME=epiz_12345678_library
DB_USER=epiz_12345678
DB_PASS=your-database-password
DB_SSL_MODE=REQUIRED
SETUP_TOKEN=pick-a-random-32-character-secret
```

`DB_SSL_MODE=REQUIRED` is needed on hosts that only accept MySQL connections over TLS. Generate `SETUP_TOKEN` locally (any password manager / random generator); it is only used once, in step 5.

### 4. Import the database with phpMyAdmin

In the panel, open **phpMyAdmin**, select your database, then **Import** these files in this order:

1. `database/001_schema.sql`
2. `database/002_seed.sql`
3. `database/003_password_resets.sql`

This is the fresh-install baseline. (Files `004_*.sql` and later are only for upgrading an existing older database; use `migrate-db.sh` locally for that.)

### 5. Create the first administrator in the browser

CLI access is unavailable on InfinityFree, so use the guarded setup page:

1. Open `https://your-domain.example/setup-first-admin.php`.
2. Enter the `SETUP_TOKEN` from `.env`, plus the administrator name, email, and password.
3. Submit. The page refuses to run once any administrator exists.
4. **Delete `public/setup-first-admin.php` via the File Manager, and remove the `SETUP_TOKEN` line from `.env`.** Both steps matter.

### 6. File permissions

In the File Manager, set permissions (chmod) `storage/logs` and `storage/uploads` to `755`. If uploads fail, raise them to `777` — the root `.htaccess` already blocks direct web access to `storage/`, and uploaded files get generated names.

### 7. Force HTTPS (after the certificate is active)

In `htdocs/.htaccess`, uncomment the two-line HTTPS redirect block at the top. Do not uncomment it before the certificate in step 1 is active, or the site will be unreachable until issuance finishes.

### 8. Verify

1. Open the home page: catalog loads, no 500 error page.
2. Log in with the administrator created in step 5.
3. As a smoke test, register a member, then borrow and return a copy.
4. Direct requests to `/app/`, `/database/`, `/storage/`, `/.env`, and `/scripts/` must return **403**. The bundled root `.htaccess` handles this; if any of them returns 200 or source code, do not use the site until `.htaccess` is fixed.
5. Delete any temporary `info.php` from step 1.

### InfinityFree notes

- **Password-reset email:** free hosting mail sending is unreliable and often disabled, so reset links may never arrive. Administrators can set a temporary password for any member on the Members page instead.
- **Scheduled tasks:** reservation expiry/promotion normally runs from `scripts/tick.php` on a cron (see Database Guide). If the panel offers cron jobs, schedule `php /htdocs/scripts/tick.php` every 5 minutes; otherwise expiry still refreshes inline on returns and cancellations, just less promptly.
- **Free-plan ad script:** InfinityFree injects an ad script into pages on free subdomains. This app sends a strict `Content-Security-Policy: script-src 'self'`, so that script is blocked in the browser console. Pages work normally; the injected ads simply do not load.
- **Custom domains** remove the subdomain advertising and are recommended for production use.

If the account supports files outside the document root, move `app`, `database`, and `storage` above the public root and update the bootstrap path. Treat this as an optional stronger arrangement, not a hosting requirement.

## Git Workflow

Commit each completed feature independently:

```text
feat: add book management
security: harden file uploads
fix: prevent duplicate active loans
perf: optimize catalog queries
docs: update deployment guide
```

Before each commit, run diagnostics, PHP lint when available, the focused test, and `git diff --check`. Never commit `.env`, runtime logs, uploaded files, or database credentials.

## Roadmap

1. Workflow reports and CSV exports
2. Broader audit coverage (record more staff actions)
3. Display uploaded cover images in the catalog (uploads are validated and stored today; the catalog shows a title-initial tile)
4. Final deployment review on a production-like host
