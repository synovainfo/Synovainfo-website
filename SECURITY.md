# Security notes (December 2026 audit)

* Never commit `.env`, database files, archives (`*.tar.gz`, `*.zip`) or uploaded files. CI (`.github/workflows/security.yml`) fails the build if you do and runs gitleaks over the full history.
* Production settings: see `laravel/.env.example` (APP_DEBUG=false, secure encrypted sessions, DB_HOST=localhost).
* Admin roles: VIEWER (read-only) < EDITOR (content) < ADMIN (leads, contacts, CVs) < SUPER_ADMIN (users, settings). Give people the lowest role they need.
* Create the first admin with `ADMIN_EMAIL=… ADMIN_PASSWORD=… php artisan db:seed --class=AdminUserSeeder`. There is no default password.
* Run `php artisan test` before every deploy — `tests/Feature/SecurityTest.php` checks headers, rate limits, roles and the HTML sanitizer.
* Report a vulnerability: security@synovainfotech.com
