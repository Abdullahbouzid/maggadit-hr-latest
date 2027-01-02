# Maggadit Attendance — Attendance & Leave Management

Arabic-first (RTL) HR platform: Laravel admin panel, REST API and a Flutter employee app.

## URLs

| Environment | URL |
| --- | --- |
| Production (admin panel + API + employee web app) | https://attendance.maggadit-projects.com |
| API root | https://attendance.maggadit-projects.com/api/v1 |
| Employee web app | https://attendance.maggadit-projects.com/app/ |

## Local setup

Requirements: PHP 8.3+, Composer, Node 20+ (for Vite assets), MySQL 8 / MariaDB 10.6+, Flutter 3.9+.

```
composer install
cp .env.example .env          # then set DB_* and run: php artisan key:generate
php artisan migrate --seed    # seeds permissions, roles and one super-admin account only
php artisan storage:link
npm install && npm run build
php artisan serve             # http://127.0.0.1:8000/admin  ·  API: /api/v1
```

The only seeded login is `admin@maggadit.ly` / `password` (Super Admin with all permissions; change the password immediately). No demo locations, employees, leave types, schedules or holidays are seeded — create them from the admin panel. You can override the seed admin with `ADMIN_NAME`, `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` before running the seeder.

Flutter app:

```
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1   # Android emulator
```

Two archives are published in `public/downloads/`:

- `maggadit-attendance-full-latest.zip` — includes `vendor/` and the built web bundle (`public/app/`), so it runs after `cp .env.example .env` + `php artisan key:generate` + `php artisan migrate --seed`.
- `maggadit-attendance-source-latest.zip` — source only; run `composer install` first.

Neither archive contains `.env`, `.runtime/`, `node_modules/`, Flutter `build/`, logs, caches or database dumps.

## Server configuration

`.env` must contain at least:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://attendance.maggadit-projects.com
SESSION_DOMAIN=null
SANCTUM_STATEFUL_DOMAINS=attendance.maggadit-projects.com
CORS_ALLOWED_ORIGINS=https://attendance.maggadit-projects.com
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=maggadit_hr
DB_USERNAME=maggadit
DB_PASSWORD=********
```

`APP_URL` drives generated URLs, storage links (`/storage`) and password-reset links, so it must be the public HTTPS domain. Behind a reverse proxy the app trusts `X-Forwarded-*` headers (`trustProxies(at: '*')` in `bootstrap/app.php`), so terminate TLS at the proxy and forward `X-Forwarded-Proto: https`.

Deploy checklist: point the `attendance` DNS record to the server, issue a TLS certificate, run `php artisan migrate --force`, `php artisan storage:link`, `php artisan config:cache`, and serve `public/` as the document root.

## Deploying to Hostinger (attendance.maggadit-projects.com)

The subdomain is hosted on Hostinger (PHP 8.3). Upload the project outside the web root and expose only `public/`:

1. Upload the repository to `~/domains/attendance.maggadit-projects.com/laravel` (or `~/laravel`).
2. In hPanel → Domains → the subdomain, set the document root to `laravel/public` (if the panel refuses, upload the contents of `public/` into `public_html` and edit `index.php` so `require __DIR__.'/../laravel/vendor/autoload.php'` and `$app = require_once __DIR__.'/../laravel/bootstrap/app.php'` point to the uploaded folder).
3. Create the MySQL database and user in hPanel, then copy `.env.production.example` to `.env` and fill `APP_KEY` (`php artisan key:generate`), DB credentials and mail settings.
4. Over SSH in the project folder run:
   ```
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan db:seed --force          # first install only
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
5. Enable the free Hostinger SSL certificate and keep `APP_URL` on `https://` so asset, storage and password-reset links stay on the domain.
6. Every deploy after that: `git pull`, `composer install --no-dev`, `php artisan migrate --force`, `php artisan config:cache`, `php artisan view:cache`.

## Employee app

The Flutter project lives in `mobile/`. Native builds call `https://attendance.maggadit-projects.com/api/v1` by default:

```
cd mobile
flutter build apk --release        # or: flutter build ipa --release
```

The web build is already served at `/app/` from `public/app` and uses the same origin, so it follows the domain automatically. For an emulator or staging backend, pass `--dart-define=API_BASE_URL=http://10.0.2.2:12000/api/v1`.

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Missed check-out workflow

When a punch is left open on a previous day, the next check-in returns
`pending_missed_checkout` and the employee app asks for the exit time and a
reason. Reports are stored in `missed_checkout_requests` and wait for a user
with the `attendance.approve-checkout` permission (super admin, HR, branch
manager, supervisor by default) on **/admin/attendance/missed-checkouts**.
Approving the time completes the attendance record, recalculates worked hours,
lateness and overtime, adds an adjustment and notifies the employee. The API
endpoint is `POST /api/v1/attendance/missed-checkout` with
`record_id`, `check_out_time` (HH:MM) and `reason`.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
