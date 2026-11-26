# EPay Management System

**National Electronic Bursary Application and Management Platform**

EPay is an academic demonstration project for digitizing bursary applications and administration in Kenya. It is not an officially deployed government system.

## Project foundation

The project uses native PHP 8.2 and a lightweight MVC-inspired structure. The public document root is `public/`; private application documents belong under `storage/private/uploads/`, outside that document root. The current foundation contains only a landing page, routing, configuration loading, session initialization, and a PDO connection factory. Student registration, administrator authentication, and bursary workflows are not implemented yet.

```text
app/
  Core/             Routing
  Controllers/      HTTP controllers (to be added)
  Database/         PDO connection factory
  Middleware/       Request middleware (to be added)
  Models/           Domain models (to be added)
  Support/          Environment and view helpers
  Views/            Page templates and shared layouts
config/             Application and database configuration
database/
  migrations/       Database migration scripts
public/
  assets/           Public CSS and JavaScript
    vendor/         Locally hosted third-party assets
  index.php         Web entry point
storage/
  logs/             Local application logs
  private/uploads/  Private uploaded documents; never serve as public files
```

## Requirements

- PHP 8.2 or newer with the PDO MySQL driver enabled
- MySQL or MariaDB, when database-backed features are introduced

No package manager or external service is required by this foundation.

Bootstrap 5.3.8 is included as a locally hosted stylesheet. The current landing page has no interactive Bootstrap components, so its JavaScript bundle is not needed.

## Local configuration

1. Copy `.env.example` to `.env`.
2. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, and `DB_PASSWORD` to match your local MySQL/MariaDB setup. Do not commit `.env`.
3. Review `APP_ENV`, `APP_DEBUG`, and `APP_TIMEZONE` for your environment.
4. Create the configured database and database user using your local database administration tool. The application does not create, start, stop, or reconfigure database services.

The small environment loader reads `.env` when present. Values already supplied by the process environment take precedence. No database connection is attempted while rendering the foundation landing page; `App\Database\Connection::getInstance()` connects only when called.

## Run locally

From the project root, start PHP's built-in development server with `php -S 127.0.0.1:8000 -t public` and open `http://127.0.0.1:8000`.

The document root must remain `public/`. Do not expose the project root or `storage/` through a web server. Configure production web servers to route requests to `public/index.php` and keep `storage/private/uploads/` inaccessible over HTTP.

## Security foundation

- Session cookies use HTTP-only, SameSite=Lax settings and are marked Secure when HTTPS is detected.
- Database access uses PDO with exception mode, associative fetches, and native prepared statements.
- Private uploads are kept outside the public document root.
- Production deployments should set `APP_DEBUG=false` and configure the web server to use HTTPS.

CSRF handling, role-based authorization, server-side form validation, upload validation, audit logging, and domain workflows will be added with their respective features; this foundation does not claim to implement them.
