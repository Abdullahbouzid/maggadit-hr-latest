# Maggadit Attendance — Attendance & Leave Management System

Custom Blade admin (Arabic RTL, design-faithful) + REST API for a Flutter employee app. Filament is installed but **no longer used** — do not add Filament resources/pages.

## Stack / runtime
- Laravel 12, Filament v4.17, MySQL (`maggadit_hr`), Sanctum, Spatie Permission.
- Admin panel at `/admin` served by `App\Http\Controllers\Admin\*` + `resources/views/admin/**`; login at `/login` (email + password).
- Design source of truth: `design/admin/*.html`, `design/assets/*`; served copies live in `public/ui/assets/` (do **not** put assets in `public/admin/` — that path collides with the `/admin` route under `php artisan serve`).
- Local server: `php artisan serve --host=0.0.0.0 --port=12000` (public host proxies to 12000).
- `php artisan serve` serves any real file/dir under `public/` before routing, so new top-level public folders must not shadow routes.
- `bootstrap/app.php` trusts all proxies (`$middleware->trustProxies(at: '*')`) so assets resolve behind the public host.

## Architecture conventions
- Business logic lives in `app/Services/**` (Attendance, Leave), never in controllers or Blade views.
- `AttendanceService`: geofence (Haversine via `App\Support\Geo`), mock-location guard, late/overtime recalculation, manual entry with adjustment log. Server clock is the source of truth (`Carbon::now()`); rejections are logged in `attendance_events` with reason codes.
- `LeaveBalanceService`: balances are stored in **minutes**; days/hours/half-day conversions use `employee.daily_hours`. Every mutation writes a `leave_balance_transactions` row (before/after).
- `LeaveRequestService`: working-day counting honours schedule working days, weekends and `OfficialHoliday` records (per leave-type flags), blocks overlapping requests, deducts on approval and restores on cancellation.
- `HolidayService` caches active holidays per request.
- `AttendanceService::markTodaysAbsences()` writes an `Absent` row once the punch-in window closes (`hr.attendance.absence_after_minutes`, default 60) and is scheduled every 5 minutes in `routes/console.php` (`hr:mark-absences`). A later genuine punch replaces the auto row (see `isAutoAbsence()`), so do not treat every `Absent` row as final.
- `hr:mark-absences --final` closes the whole day for every active employee and runs daily at 23:50; it covers scheduler gaps and late shifts. Both paths notify the direct manager and the site manager (type `absence`) when a real absence is recorded.
- `AttendanceRecord::justificationReason()` is the reason shown in the attendance/absence report (HTML, print, PDF, CSV, XLSX): last `attendance_adjustments.reason`, else `notes` (the auto-absence note explains why the row exists).
- Rejected punches are de-duplicated per employee/type/day: only the first `attendance_events` row is kept and later attempts increment `meta.attempts` (`logEvent()`), so the review screen lists one row per incident.
- Geofence is **circle only**: `latitude`, `longitude`, `geofence_radius_m`. `Geo::distanceMeters()` (Haversine) is the single check, run on the server; the mobile app repeats it only to enable the button. A site can therefore be a 100 m head office or a 2–20 m centre (accuracy slack in `hr.attendance.*` keeps tiny circles usable). No polygon columns, validation, UI or app code remain.

## Custom admin notes
- Layout: `resources/views/admin/layout.blade.php` (sidebar/topbar, RTL, `@section('page')` highlights nav). Views are `@extends('admin.layout')` and set `title`/`crumb`/`page`.
- Nav counters come from a `View::composer('admin.*')` in `AppServiceProvider` (`$navEmployeeCount`, `$navPendingLeaves`, `$navRejectedCount`).
- Guards: `redirectGuestsTo(fn () => route('admin.login'))` in `bootstrap/app.php`; `Gate::before` grants `super_admin` every ability.
- Pagination markup: `@include('admin.partials.pagination', ['paginator' => $paginator])`.
- Job positions use `title_ar`/`title_en` (not `name_ar`); attendance events use `rejection_reason` + `event_at`; balance transactions expose `createdBy()`.

## Admin page pattern: one page per action
Every module uses dedicated pages — index pages are list-only (KPIs + table + action links) and never embed create/edit forms:
- `GET /admin/{module}/create` → `{module}.create` (form partial `admin/{module}/_form.blade.php`)
- `POST /admin/{module}` → `store`, then redirect to `show`
- `GET /admin/{module}/{id}` → `show` (details + related tables + actions)
- `GET /admin/{module}/{id}/edit` → `edit` (same `_form` partial, `PUT` update), redirect to `show`
- Roles & permissions: `/admin/roles` (matrix, `RoleController@index`) and `/admin/roles/{role}/edit`; permission labels/groups come from `app/Support/PermissionCatalog.php`, `super_admin` is read-only there.
- `/admin/settings` renders the read-only catalog in `app/Support/SettingsCatalog.php` (labels + explanations for every `config('hr.*')` key). Add a new key to both the config file and the catalog, and to `lang/en.json`.
- Sub-actions have their own pages too: `schedules/{id}/edit`, `shifts/create|{id}/edit`, `attendance/{id}/justify`, `leave-balances/charge` (+ `leave-balances/{employee}`), `leave-requests/{id}/reject`, `transfers/create`.
Never reintroduce query-string editing (`?edit=`, `?justify=`, `?edit_shift=`); row actions link to `show`/`edit` routes. Guard: `tests/Feature/AdminPanelTest::test_dedicated_create_edit_and_show_pages_render` asserts every page returns 200.
Blade gotcha: `@php ... @endphp` must span multiple lines; a single-line block compiles to a literal `@php` and breaks the view. Use `@php($x = ...)` per statement instead.

## Destructive actions (delete)
- Every admin module exposes `DELETE /admin/{module}/{id}` → `<Module>Controller::destroy` with `abort_unless($request->user()->can('<module>.delete'), 403)`. Permissions are declared in `app/Support/PermissionCatalog.php` (add there, then run `php artisan db:seed --class=RolesAndPermissionsSeeder` to sync roles).
- Rows/headers use the shared partial `resources/views/admin/partials/delete-form.blade.php` (`action`, `confirm`, optional `label`/`buttonClass`) — it renders `@csrf` + `@method('DELETE')` and `data-confirm`. The layout's inline script confirms `form[data-confirm]` submissions, so no extra JS is needed.
- Guards: employees block while managing departments/direct reports; work locations block while employees are assigned; leave types block while balances/requests exist; transfers only allow deleting the latest record and revert `employees.work_location_id`; users block self-delete and deleting the last `super_admin`; approved leave requests restore the balance via `LeaveBalanceService::restoreForRequest()`.
- Soft deletes: employees, attendance records, leave types, leave requests, work locations, holidays. Hard deletes: attendance events (rejected attempts), notifications, users (roles + tokens cleaned first). Every destroy writes an `AuditLogger::log()` entry.
- Tests: `tests/Feature/AdminDeleteTest.php` covers each guard, permission gate, soft-delete/restore semantics and UI visibility of the delete buttons.

## Filament notes (v4, legacy — unused)
- Navigation group property must be typed `protected static string|\UnitEnum|null $navigationGroup` (no leading backslash on `UnitEnum`), otherwise fatal error.
- New resources use inline `form()`/`table()` in the resource class (no separate Schemas/Tables classes) for the Leave/Holiday modules; older HR resources use `Schemas/` + `Tables/` subfolders.
- Resource actions that mutate balances/status call the services via `app(...)` inside `->action()`.

## Employee login provisioning
- `EmployeeAccountService` creates the Sanctum login next to the employee file: the create form has a "Create the login now" switch (on by default), email, generated password and role (`employee` default). Duplicate emails are rejected before the employee row is written.
- Suspending/resigning/terminating an employee flips `users.is_active` and revokes tokens (`syncStatus`); the edit form can reset the password, which also revokes app sessions.
- Employee numbers are suggested automatically (`EMP-0001`) on the create page.

## API (v1)
- `POST /api/v1/auth/login` (employee_number + password) returns Sanctum token; all other routes behind `auth:sanctum`.
- Attendance: `GET attendance/today`, `POST attendance/check-in|check-out` (422 with `reason` = `outside_geofence` / `already_checked_in` / `mock_location`).
- Leaves: `GET leaves/balances`, `GET|POST leaves`, `POST leaves/{id}/cancel`. Holidays: `GET holidays`.

## Tests
- Geofence mode switch uses `.seg` / `.seg-item` (segmented control, `is-active`), not the underline `.tab` style. Location picker UI: `.loc-tabs` / `.loc-tab` pill tabs (white = unassigned, light purple = assigned, solid brand = primary; the star inside a pill sets primary). Shared by the employee form and the bulk-edit modal.
- Bulk edit: `POST /admin/employees/bulk` (`employees.bulk`) — checkboxes in the table post through a standalone `#bulk-form` (HTML `form=` attribute, no nested forms); only non-empty fields are applied, locations go through `EmployeeLocationAssigner::sync()` with append/replace mode.
- Login stamps `users.last_login_at` on both the admin form and `POST api/v1/auth/login`; the API also refuses deactivated login accounts. Employee profile shows the linked account (status, email, last sign-in).
- `php artisan test` — 232 tests (attendance geofence/late/duplicate, leave balance charge/approve/reject/overlap, API login & check-in/leave payloads, FCM payload, admin panel pages render). Uses SQLite in-memory (`RefreshDatabase`).
- Carbon 3 gotcha: `diffInMinutes` is signed — use `$allowed->diffInMinutes($at)` for positive lateness.

## Seeders
`RolesAndPermissionsSeeder` → `DemoDataSeeder` → `LeaveTypeSeeder` (6 types + balances) → `OfficialHolidaySeeder` → `AttendanceDemoSeeder` (5 working days of check-in/out for 6 employees via `Carbon::setTestNow`).

## Flutter employee app (`mobile/`)
- Flutter 3.50.3 SDK lives at `/workspace/flutter` (`export PATH=/workspace/flutter/bin:$PATH`).
- Architecture: `core/` (api, storage, theme, location, widgets, utils) → `models/hr_models.dart` → `repositories/hr_repository.dart` → `state/*_state.dart` (ChangeNotifier + provider) → `features/*` screens.
- API base: same-origin `/api/v1` on web (`Uri.base.origin`); native builds default to `https://attendance.maggadit-projects.com/api/v1` (`mobile/lib/core/api/api_config.dart`). Override with `--dart-define=API_BASE_URL=http://10.0.2.2:12000/api/v1` for an emulator or staging.
- GPS: `LocationService` (geolocator). Web preview defaults to a demo point ~25 m from the work location; the server remains the authority.
- Deep link: `?tab=0..4` selects the initial bottom-nav tab.
- Preview auto-login (build-time only): `--dart-define=PREVIEW_EMPLOYEE=MGD-0001 --dart-define=PREVIEW_PASSWORD=password`.
- Build + publish: `flutter build web --release --base-href=/app/` then copy `build/web` → `public/app` (served by Laravel at `/app/`, so no CORS).
- Tests: `flutter test` — 46 tests (models, formatters, haversine geofence math, attendance state distance/inside checks, policies screen, `attendance_leave_models_test.dart` for today/leave payloads, `app_l10n_test.dart` for the redesigned screens' English copy). `AttendanceState.distanceMeters` is the centre distance; the fence shortfall lives in `outsideByMeters`. If tests fail with framework-internal type errors, run `flutter pub get` first (stale `.dart_tool`).
- Seeded demo logins: employees `MGD-0001..` with password `password` (admin web login uses `admin@maggadit.ly` / `password`).

## Design fidelity notes
- Source of truth: `design/admin/*.html` + `design/assets/{tokens,app}.css` (RTL mockups). Served admin CSS is a copy at `public/ui/assets/`.
- Dashboard absence KPI counts only employees whose schedule says today is a working day (`WorkScheduleResolver`), and shows «يوم راحة — لا دوام مجدول» instead of a rate on weekly rest days / official holidays.
- Dashboard mirrors the mockup: 5 KPI cards with day-over-day trends, weekly SVG bar chart, SVG donut (attendance distribution), locations map with geofence rings, pending-approval list with inline approve/reject.
- Shared partials: `admin.partials.charts` (weekly + donut), `admin.partials.locations-map` (map, optional `showManageLink` / `mapHeight`), `admin.partials.pagination`.
- Admin nav mirrors the mockup groups: الرئيسية / الموظفون (+التنقلات) / الحضور والانصراف / الإجازات / العمليات (+الإشعارات) / النظام (+سجل التدقيق).
- Audit trail: `audit_logs` table + `App\Services\Audit\AuditLogger::log()` wired into leave approve/reject, manual attendance and balance charges; view at `/admin/audit-log`.
- Demo data: `AttendanceDemoSeeder` (7 days, all employees), `LeaveRequestDemoSeeder` (4 pending requests). Both are idempotent.

## Org structure (departments)
- `/admin/departments` mirrors `design/admin/departments.html`: org-chart card (root "الإدارة العامة" → departments → sub-departments), departments table (manager / employee count / status), job-positions table (department / employee count).
- CRUD lives in `Admin\DepartmentController` (index/store/update/destroy) and `Admin\JobPositionController` (store/update/destroy); validation inside the controllers, permission checks `departments.*` / `job-positions.*`, every write goes through `AuditLogger`.
- Editing is query-string driven: `?edit={id}` opens the department form, `?edit_position={id}` opens the position form (both anchored with `#department-form` / `#position-form`).
- Departments with employees or sub-departments cannot be deleted; positions linked to employees cannot be deleted.
- Tests: `tests/Feature/OrgStructureTest.php`.

## Work schedules & attendance timings
- `/admin/schedules` (nav «جداول وأنواع الدوام») manages **schedule types** (fixed / shift / flexible) and the **weekly table**: each weekday can have its own start/end, grace, break, and punch-in/punch-out windows. Editing is query-string driven: `?edit={id}` (form anchored `#schedule-form`), `?edit_shift={id}` (`#shift-form`).
- `/admin/schedules/assign` bulk-assigns employees to a schedule with `effective_from`; the previous open assignment is closed (`effective_to = from - 1 day`) and history is kept in `employee_schedule_assignments`.
- Tables: `work_schedule_days` (per-weekday rules, unique on schedule+weekday) and `employee_schedule_assignments`; `work_schedules` gained `code`, `name_en`, punch windows, `early_leave_grace_minutes`, `overtime_minimum_minutes`, `crosses_midnight`.
- Resolution: `App\Services\Schedule\WorkScheduleResolver::for(Employee, date)` → `App\DTOs\ScheduleRule` (dated assignment → employee schedule → system default; day row overrides schedule defaults; overnight shifts roll `end` to next day).
- `AttendanceService::checkIn` now rejects with `not_working_day`, `punch_too_early`, `punch_window_closed`; `checkOut` rejects after `punch_out_to`. `late_minutes` is computed from `start + grace`; `recalculate()` derives `worked`, `early_leave_minutes` (minus grace), `overtime_minutes` (only above `overtime_minimum_minutes`).
- Absence/overtime/justification: `AttendanceService::markAbsences(date)` (skips holidays, marks approved leaves as `leave`), `justifyLate(record, minutes, reason)` stores `raw_late_minutes` + `justified_minutes`, writes `attendance_adjustments` and an audit entry. UI: «رصد غياب اليوم» button + «تبرير» per row on `/admin/attendance`.
- Permissions: `work-schedules.{view,create,update,delete,assign}`, `work-shifts.{view,create,update,delete}` (branch manager gets view only).
- API: `GET /api/v1/attendance/today` returns a `schedule` block (`start_time`, `end_time`, punch windows, `can_check_in`, `can_check_out`, `late_after`); records expose `raw_late_minutes` / `justified_minutes`.
- Seeders: `WorkScheduleSeeder` (morning 08–16, evening 16–00, alternating Sun/Tue/Thu morning + Mon/Wed evening, shifts صباحي/مسائي/ليلي, employees split 6/3/3, backfills day rows for legacy schedules). `AttendanceDemoSeeder` follows each employee's resolved rule.
- Tests: `tests/Feature/WorkScheduleTest.php` (resolver per-day rules, punch windows, grace/late, overtime threshold, early leave, absences vs holidays, justification, admin CRUD + assignment, permission gates).

## Leave announcements (`/admin/announcements`)
- `leave_announcements` (title/body ar+en, date range, `target_type` = all|departments|employees, `leave_type_id`, flags `marks_attendance`, `as_holiday`, `deducts_balance`, `notify_employees`, `applied_at`, `records_count`, `created_by`) + pivots `leave_announcement_department` / `leave_announcement_employee`.
- `App\Services\Leave\LeaveAnnouncementService`: `apply()` walks each working day of the range for the targeted employees, creates `attendance_records` with `status = leave|holiday`, `leave_announcement_id`, note = title, and **never overwrites** an existing row (counted as `skipped`); optional balance deduction goes through `LeaveBalanceService`; each targeted employee with a user gets a database notification (`type = announcement`). `revert()` deletes only the rows it generated (balance ledger entries are not reversed).
- Announcements are *not* `OfficialHoliday` rows: holidays stay company-wide and drive leave-day counting; announcements target audiences and write attendance directly.
- Routes/controller: `AnnouncementController` (index/create/store/show/edit/update/destroy/apply/revert) with `announcements.{view,create,update,delete}` gates; nav item «الإعلانات» under الإجازات.
- Shared feed: `/admin/notifications` renders active announcements (`.announce-card` in `app.css`) above the personal notifications; `GET /api/v1/announcements` returns the ones targeting the caller's employee (`targetsEmployee()`), and the Flutter `NotificationsScreen` lists them above the notification list (`NotificationState.announcements`).
- Tests: `tests/Feature/LeaveAnnouncementTest.php` (department targeting, holiday status, no-overwrite, notification, revert, balance deduction, API scoping, permission gates, panel create).

## Multi-location punching & transfer log
- `employee_work_locations` (pivot: `is_primary`, `valid_from`, `valid_to`) extends the single `employees.work_location_id`. `AttendanceService::locationsFor(Employee)` returns every punchable location today (primary + assigned, honouring validity dates and `is_active`) and the geofence check accepts any of them.
- `/admin/transfers` («مواقع الموظفين») is a **read view of employees with their locations** (primary, assigned chips, effective count) with a search box and location filter; `/admin/transfers/locations?employee={id}` edits assignments (`TransferController::syncLocations`, primary is force-included), and `/admin/transfers/history` keeps the old `employee_transfers` log (`TransferController::history`).
- `/admin/employees/{id}` renders «مواقع تسجيل الحضور والانصراف» from the same service (rows come from the pivot plus a synthesized primary row so the table is complete), showing city, coordinates, radius, validity and `أساسي · فعّال` state.

## Approving rejected punch attempts
- `POST /admin/attendance/review/{event}/approve` (`attendance.review.approve`) → `AttendanceController::approveEvent` → `AttendanceService::approveRejectedEvent($event, $reason, $user)`. The geofence is bypassed deliberately; the **justification is mandatory** (`min:5`), stored on the event `meta.approval_reason`, in `attendance_adjustments.reason`, in the record `notes`, and in `AuditLogger` (`attendance.review.approved`). Only `result = rejected` events can be approved, a check-in needs no existing record for the day, a check-out needs a check-in, and the employee gets a notification.
- `/admin/attendance/review` has two tabs: «مرفوضة» (approve form inside a `<details>` per row + reason filter) and «معتمدة» (`?result=approved`, shows the stored justification and a link to the record).

## Attendance permits / أذونات (`/admin/permissions`, `/admin/permission-types`)
- Tables: `attendance_permission_types` (code, name_ar/en, category, `requires_approval`, `requires_document`, `counts_as_work`, `max_minutes_per_request`, `max_per_month`, `is_active`, `sort_order`) and `attendance_permissions` (employee, type, `work_date`, `from_time`, `to_time`, `minutes`, reason, attachment, `status` = `PermissionStatus`, decision fields, `attendance_record_id`, soft deletes).
- `App\Services\Attendance\AttendancePermissionService`: `create()` (validates the type is active, end > start, `max_minutes_per_request`, monthly cap, overlap with other permits), `approve()` / `reject()` (status guard + `AuditLogger` + employee notification), `approvedForDate()`, and `syncRecord()` which projects approved minutes onto the attendance record.
- `syncRecord()` caps excused minutes at the actual late/early minutes (`min($lateExcused, $rawLate)`), so `permission_justified_minutes` can never exceed `raw_late_minutes`; anything left over lands in `permission_minutes` (time credited as work).
- `AttendanceService` subtracts `permission_justified_minutes` when recomputing `late_minutes`; `AttendanceRecord` also stores `permission_minutes`, `permission_justified_minutes`, `excused_early_minutes`.
- Admin: `/admin/permissions` (filters by type/employee/status/date, approve/reject inline, delete), `/admin/permissions/create`, `/admin/permissions/{id}`; `/admin/permission-types` manages the catalogue (a type with requests cannot be deleted — deactivate it). Gates: `attendance-permissions.*` and `permission-types.*` (`PermissionCatalog`).
- Reports: `AttendanceReportService` exposes `with_permissions` filter, `permission_minutes` / `permissions` summary keys and `permission_minutes` per employee; the HTML table, CSV, XLSX (`AttendanceReportWorkbook`) and mPDF view all carry «أذونات (د)» / «مبرَّر بإذن (د)».
- API: `GET /api/v1/permissions/types`, `GET|POST /api/v1/permissions`, `POST /api/v1/permissions/{id}/cancel` (`StoreAttendancePermissionRequest`); `GET /api/v1/attendance/today` also returns `today_permissions` (`type`, `from_time`, `to_time`, `minutes`), and attendance payloads include `permission_minutes`, `permission_justified_minutes`, `excused_early_minutes`.
- Flutter: `PermissionState` (+`lib/features/permissions/{permissions,permission_request}_screen.dart`), tab «الأذونات» in `AppShell` (6 tabs), quick action + today's-permit card on the home screen.
- Tests: `tests/Feature/AttendancePermissionTest.php`, `mobile/test/permission_model_test.dart`.

## GPS accuracy guard
- `AttendanceService` rejects punches whose `GeoPoint.accuracy` exceeds `config('hr.attendance.max_accuracy_m')` with `reason = low_accuracy` (server-side check, independent of the app); `WorkLocation` payload exposes the same limit as `max_accuracy_m` so the app can pre-validate.

## Freehand geofence (`geofence_type = drawn`)
- `work_locations.geofence_type` accepts `circle`, `polygon` and `drawn`; `WorkLocation::isPolygon()` covers both vertex-based modes, `isFreehand()` flags `drawn`, and the point-in-polygon check is shared.
- Admin picker (`resources/views/admin/partials/location-picker.blade.php`) has a third tab «رسم حر: تتبّع الحدود» that samples pointer positions while dragging and closes the shape on release; validation decodes the JSON vertices in `polygonFromRequest()`.

## Notifications (in-app + FCM push)
- `App\Services\Notifications\NotificationService` is the single entry point: it writes the `notifications` row (`type` + `title`/`body` in `data`) and mirrors it to the user's `device_tokens` through `PushSender`. Call sites: check-in/out (`Api\AttendanceController`), leave submit/approve/reject (`LeaveRequestService`), manual balance top-ups (`LeaveBalanceService::charge`, deductions are silent), announcements (`LeaveAnnouncementService`).
- `PushSender` speaks FCM **HTTP v1** with a service-account JWT cached in `Cache` (`fcm.access_token`); it needs `services.fcm.project_id` + `services.fcm.service_account` (`FCM_PROJECT_ID`, `FCM_SERVICE_ACCOUNT` = single-line JSON). Without credentials it logs `push.skipped.not_configured` and the in-app notification still lands; `UNREGISTERED`/`NOT_FOUND` responses prune the token row.
- API: `POST /api/v1/device-tokens` (`token`, `platform`, `device_name`, `app_version`) and `DELETE /api/v1/device-tokens` (`token`), both behind `auth:sanctum`; table `device_tokens` (`user_id`, unique `token`, `last_seen_at`).
- Flutter: `PushService` (`mobile/lib/core/notifications/push_service.dart`) owns Firebase init, permission prompts, FCM token registration/refresh (`HrRepository.registerDeviceToken`), foreground → local heads-up notifications and unregister on logout (`AuthState` calls `start()`/`stop()`). Dormant when no `google-services.json`; the legacy `--dart-define=FCM_TOKEN=...` path is still honoured. Setup steps: `docs/push-notifications.md`.
- Android manifest declares `default_notification_channel_id = maggadit_attendance` (matches `PushService.channelId`) so OS-drawn background notifications are lock-screen banners; `google-services` Gradle plugin is applied only when `mobile/android/app/google-services.json` exists (project `ly-maggadit-maggadit-hr`, package `ly.maggadit.maggadit_hr`; the JSON is git-ignored and excluded from the public source archive). `flutter_local_notifications` 23.x forces `compileSdk = 37` and core library desugaring (`coreLibraryDesugaring("com.android.tools:desugar_jdk_libs:2.1.5")`) in `android/app/build.gradle.kts`. iOS `AppDelegate` calls `FirebaseApp.configure()` only when `GoogleService-Info.plist` is bundled and `Info.plist` has `UIBackgroundModes = remote-notification`.
- FCM payload (`PushSender`): `android.notification` sets `channel_id`, `sound`, `visibility=PUBLIC`; `apns.payload.aps` sets `sound` + `interruption-level=time-sensitive`.
- Tests: `tests/Feature/Api/NotificationDeliveryTest.php` (token register/delete, API feed + read-all, check-in notification, real JWT+FCM call against `Http::fake`, lock-screen channel payload, UNREGISTERED pruning, skip without credentials) and `tests/Feature/AttendanceReviewApprovalTest.php`, `tests/Feature/EmployeeLocationsAdminTest.php`.

## Local environment (resets outside /workspace)
- Only `/workspace` survives between sessions: PHP/MariaDB packages and `/var/lib/mysql` are gone after a reset. MariaDB data dir is kept at `.runtime/mysql`; logs in `.runtime/logs`.
- Bootstrap: `sudo apt-get install -y php-cli php-mbstring php-xml php-curl php-zip php-bcmath php-mysql php-intl php-gd php-sqlite3 mariadb-server` (on Debian 13 trixie the packages are versioned: `php8.4-cli php8.4-sqlite3 php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-intl php8.4-bcmath php8.4-mysql`); `sudo -u mysql /usr/sbin/mariadbd --datadir=/workspace/project/.runtime/mysql --socket=/tmp/mysqld.sock --port=3306 --bind-address=127.0.0.1 --skip-log-bin &`; `php artisan migrate --force && php artisan db:seed --force`; `php artisan serve --host=0.0.0.0 --port=12000`.
- If `.runtime/mysql` is corrupted after a reset (`InnoDB: Tablespace ... was not found`), move it aside, re-run `mariadb-install-db`, then `php artisan migrate:fresh --seed --force`.
- Migration ordering matters on MariaDB 11: `leave_balance_transactions` (FK → `leave_requests`) is created after `leave_requests` in `2026_12_13_151000_create_leave_tables.php`.
- `phpunit.xml` uses `<server>` entries (not `<env>`): the shell exports `APP_ENV=local` / `DB_CONNECTION=mysql`, and Laravel's immutable env repository reads `$_SERVER` first — `<env>` alone would run tests against the dev MySQL DB.

## Branding & naming
- Product name is **Maggadit Attendance** (`APP_NAME`, `CFBundleDisplayName`, `android:label`, web manifest, Flutter `MaterialApp.title`).
- Icon set is generated from `mobile/assets/branding/logo_mark_white.png` over the logo background `#4B4C50`: legacy `mipmap-*/ic_launcher(.round).png` (mark at 66%), adaptive `drawable-*/ic_launcher_foreground.png` (mark at 42% inside the 108dp safe zone), `mobile/web/icons/*`, `public/ui/assets/app-icon.png`, `public/apple-touch-icon.png`, `public/favicon.ico`/`.png`. Regenerate with Pillow (`Image.alpha_composite`) instead of hand-editing.
- Brand palette: purple `--brand-500 #7C5CA8` (+`50/100/200/300/600/700`), charcoal `#4B4C50` for logo plates and the mobile header gradient; keep `BrandLogoPlate` for in-app headers.
- Legal pages for store review: `GET /privacy` and `GET /support` (`resources/views/legal/*`, public, bilingual, contact from `config('hr.brand.legal_email')` / `LEGAL_CONTACT_EMAIL`, default `support@maggadit.com`). The support page also links the production console `https://attendance.maggadit-projects.com/login` (`APP_URL`).
- App login screens never prefill or advertise credentials (guarded by `mobile/test/login_screen_test.dart`); demo accounts live only in the seeders.

## iOS build (prepared, built on macOS)
- `mobile/ios` is generated with bundle id `com.maggadit.attendance`, display name `Maggadit Attendance`, `NSLocationWhenInUseUsageDescription` only (no background location), `ITSAppUsesNonExemptEncryption=false`, and a registered `PrivacyInfo.xcprivacy` (location/name/email/phone/user-id collected for app functionality; UserDefaults + file timestamp + disk space + boot time API reasons).
- Icons + launch image live in `Assets.xcassets` and are generated from `assets/branding/app_icon.png` / `logo_mark_white.png`; launch background is `#2E2438` with the full `logo_full` lockup.
- Building/signing requires macOS + Xcode — `flutter build ipa --export-options-plist=ios/ExportOptions.plist`. Full publishing + App Review checklist: `docs/ios-release.md`.

## Mobile branding assets
- `mobile/assets/branding/app_icon_source.png` is the approved artwork (1024², charcoal `#494C53` background, white/purple diamond mark above the Maggadit wordmark). `scripts/build-brand-assets.py` derives everything from it and samples the background colour from the artwork itself: `app_icon.png` (full-bleed square), `app_cover.png` (rounded, legacy), Android legacy/round mipmaps, adaptive-icon foreground (mark only, safe-zone padded) + a solid `drawable/ic_launcher_background.xml`, per-density `splash_cover.png`, `values/colors.xml` splash colour, PWA icons, `public/ui/assets/app-icon.png` and the admin marks `logo-mark-white.png` / `logo-mark-brand.png` / `logo-full.png`. Re-run it after replacing the source image; never hand-edit the generated PNGs. In-app branding uses `BrandLogoPlate` (`mobile/lib/core/widgets/brand_logo.dart`) — the full lockup clipped to a rounded card with a soft shadow, shared by the splash and login screens.
- Native splash uses the **full logo artwork** (`logo_full.png`, same as `BrandLogoPlate`) rounded at 22% on `@color/splash_background #2E2438` (midpoint of the in-app auth gradient) across `drawable-{m,h,xh,xxh,xxxh}dpi/splash_cover.png` and `drawable-nodpi`, plus the iOS `LaunchImage` set (240/480/720) with the storyboard background set to the same `#2E2438`. `scripts/build-brand-assets.py` regenerates all of them (needs numpy + Pillow; `LOGO_FULL`, `SPLASH_BG`, `SPLASH_RADIUS_RATIO`). The in-app `_SplashScreen` shows `BrandLogoPlate` (`logo_full.png` on the charcoal `#494C53` plate) over `AppColors.authGradient` so native → Flutter has no colour jump.

## Mobile attendance & leave screens (redesigned)
- `AttendanceScreen` shows the live geofence map (`geofence_map.dart`), distance/radius chip, inside/outside state, GPS accuracy, mock-location warning, schedule/shift card, check-in/out buttons (check-out follows server `check_out_requires_location`), last punch summary and a rejected-attempts note. The server (`AttendanceController`) remains the authority; web preview builds accept `--dart-define=PREVIEW_GEOFIX=lat,lng` (e.g. `32.88745,13.1913` inside, `32.9200,13.2500` outside).
- **Leave balances / accrual:** `leave_types.accrual_mode` (`yearly` | `monthly`) controls how each type is credited. Yearly logs one `accrual` transaction (`period_key=grant-<year>`); monthly credits 1/12 of `annual_days` per elapsed month (`period_key=accrual-<year>-<mm>`), starting from the hire month (`LeaveBalanceService::accruableMonths`). `hr:accrue-leave` (scheduled daily 00:20, `withoutOverlapping`) runs `processYear()` for active employees and idempotently catches up missing months. Carry-over: when `carry_over` is on, creating/touching a year's balance copies the previous year's remaining balance (capped by `max_carry_over_days`; 0/null = full remainder) as a `carry_over` transaction (`period_key=carryover-<from>-<to>`, updates `carried_minutes`) — idempotent via the unique `(employee_id, leave_type_id, type, period_key)` index. Ledger types now include `accrual` and `carry_over` (translations in `lang/*/ui.php`). `LeaveBalanceService::checkForRequest()` / `approvalHint()` power the balance verification card on `/admin/leave-requests/{id}` and the Filament approval modal (current / requested / remaining + accrual & carry-over policy, warns when insufficient); the server re-validates inside `deductForRequest()` before deducting. Admin `/admin/leave-balances` has a year selector and shows accrual mode + carry-over policy. Leave types admin form/Filament include the accrual mode selector; `GET /api/v1/leave-types` exposes `accrual_mode`, `carry_over`, `max_carry_over_days`.
- `LeaveRequestService` implements a two-stage approval chain: `submit()` creates approval level 1 (direct manager, when the employee has one with a user account) and level 2 (HR pool). A non-HR approver completes level 1 and the request stays `pending` (no balance movement); the final level-2 approval is restricted to roles `super_admin` / `admin` / `hr_manager` (or an HR user acting early, which marks both levels). `approve()` re-validates the balance via `LeaveBalanceService::deductForRequest()` inside the same transaction (blocks approval if insufficient) and writes a `leave_balance_transactions` deduction in the original unit (`days` / `half_day` / `hours`); `days` is stored as `0.5 * workingDays` for `half_day` and `0` for `hours` (with `hours` set), and `requestedQuantity()` keeps the original unit so hourly / half-day requests no longer deduct a full day. Rejecting keeps the balance; cancelling an approved request restores it. Admin views show the pending stage (`بانتظار المدير المباشر` / `بانتظار الموارد البشرية`) and role-aware buttons (`اعتماد المدير` / `اعتماد نهائي`); Filament resource actions catch balance exceptions. `DemoDataSeeder` assigns managers (MGD-0005 etc. → MGD-0003 branch manager; others → MGD-0002 HR specialist) so the demo flow is Manager → HR.
- `LeaveScreen` (balances + request list with pending/approved/rejected filters, cancel action) and `LeaveRequestScreen` (days / half day / hours units, date range, reason, PDF/image attachment up to 5 MB via `FilePicker.pickFile`, live balance check, approval path hint). API payloads (`LeaveController::payload`) include `can_cancel`, `has_attachment`, `decision_notes`, `decided_by_name`, `decided_at`, and an `approvals[]` chain (`level`, `status`, `approver_name`, `notes`, `acted_at`) sorted by level. `AttendanceController::today` exposes `work_location.city/address`, `work_locations[]`, `schedule`, `max_accuracy_m`, `accuracy_slack_m`, `check_out_requires_location`.
- New English translations for these screens live in `AppL10n._en` + `_rules` (`lib/core/i18n/app_l10n.dart`); keep mirrored design shots (`design/shots` → `public/design/shots`) refreshed from preview builds.

## Android release build
- `android/app/src/main/AndroidManifest.xml` must keep `INTERNET` (release builds do **not** inherit it from the debug manifest — its absence was why the first APK could not reach the API) plus `ACCESS_FINE/COARSE_LOCATION` (geolocator) and `POST_NOTIFICATIONS`.
- Toolchain lives outside the repo: JDK 21 (`openjdk-21-jdk-headless`) and the SDK at `/workspace/android-sdk` (cmdline-tools + platform-tools + platforms;android-36 + build-tools;36.0.0). `mobile/android/local.properties` points `sdk.dir` there; `flutter config --android-sdk /workspace/android-sdk` after a reset.
- Build: `cd mobile && flutter build apk --release --dart-define=API_BASE_URL=https://attendance.maggadit-projects.com/api/v1` (the default in `api_config.dart` is the same URL; web builds resolve `/api/v1` from `Uri.base.origin`).
- Publish: copy the APK to `public/downloads/maggadit-hr-latest.apk` (+ a versioned copy); `GET /download/app` (`route('app.download')`, linked from the admin sidebar) streams it as `maggadit-hr.apk`. Web bundle: `flutter build web --release --base-href=/app/` then replace `public/app/`.
- Source archive: `python3 scripts/package-source.py` writes `public/downloads/maggadit-hr-source-latest.zip` (+ dated copy) excluding `.env`, `vendor/`, `node_modules/`, `.git`, `.runtime`, `mobile/build`, `mobile/.dart_tool`, `local.properties`, storage caches and `public/downloads/`. Served by `GET /download/source` (`route('source.download')`). Never add real `.env` files to that archive — it is publicly downloadable.

## Theme (dark / light) & bilingual UI (ar / en)
- Theme lives on `<html data-theme="light|dark">`. Server renders it from the `theme` cookie (default `light`), the inline `<head>` script re-applies `localStorage['maggadit-theme']` before paint to avoid a flash, and `#theme-toggle` in the topbar (and on the login page) flips `data-theme`, writes `localStorage` **and** the `theme` cookie so the next request renders correctly.
- All colours come from CSS tokens in `public/ui/assets/app.css`; the dark palette is the `html[data-theme="dark"]` block that redefines `--bg`, `--surface`, `--line`, `--ink-*` and brand tones. Never hard-code hex values in views — add or reuse a token. The stylesheet link carries `?v={{ filemtime(...) }}` so edits are picked up without a hard reload.
- `theme` and `locale` cookies are exempt from `EncryptCookies` (`bootstrap/app.php`) because JavaScript writes them; without the exemption the server would ignore them and fall back to the defaults.
- Locale: `/locale/{ar|en}` (`route('locale.switch')`) stores the choice in session + a forever cookie; `App\Http\Middleware\SetLocale` (appended to the `web` group in `bootstrap/app.php`) calls `app()->setLocale()` and ignores unsupported values.
- `<html lang dir>` and the sidebar role label are driven by `app()->getLocale()`; `ar` → `rtl`, `en` → `ltr`. Layouts use logical CSS properties (`margin-inline-start`, `inset-inline-end`) so both directions work.
- Translation convention: views, controllers, services and exceptions call `__('<arabic text>')` and the Arabic string itself is the key. `lang/en.json` maps every key to English (single flat dictionary, ~1450 entries, keys sorted). Arabic needs no file — a missing locale file falls back to the key. `LocalizationTest` fails the build when a `__(...)` key used in `app/` or `resources/views` is missing from `lang/en.json`.
- Key matching is exact, including trailing spaces used by string concatenation (`'إسناد مواقع عمل للموظف '`). Do not add trimmed variants by hand; add the literal key the code passes.
- API localization: `App\Http\Middleware\SetApiLocale` (prepended to the `api` group) reads `Accept-Language`; anything other than `en` keeps the Arabic default.
- Bilingual model names: `App\Models\Concerns\HasLocalizedName` exposes `display_name` from `name_ar`/`name_en` (or `title_ar`/`title_en`, `full_name_ar`/`full_name_en`) based on `app()->getLocale()`.
- Flutter app i18n: screens author Arabic copy and render it through `TrText`/`context.tr`; `AppL10n.translate` (lib/core/i18n/app_l10n.dart) maps it to English via `_en` plus ordered `_rules` regexes, normalizes Arabic duration units ("8 س" → "8 h"), and translates " · "-joined summaries segment by segment. `tr('...')` is the non-widget entry point; keep new generic rules from swallowing `·` (use `[^·]+`).
- Flutter formatting helpers in `lib/core/utils/format.dart` follow the active locale (`DateFormat(..., activeL10n.code)`), so durations print "3 س 20 د" in Arabic and "3 h 20 m" in English; `minutesLabel`/`hoursLabel` are the only place units are produced.
- Structured strings (enum labels, role names, theme/language labels) live in `lang/{ar,en}/ui.php` under `ui.*`. Enum `getLabel()` methods return `__("ui.enums.<group>.{$this->value}")`, so statuses translate everywhere (badges, filters, API-free UI) without touching call sites.
- When adding UI text: wrap it in `__()`, then add the English entry to `lang/en.json` (or `ui.php` for structured data). `tests/Feature/LocalizationTest.php` fails the suite if any `__()` key used in a view is missing from `en.json`, so the dictionary cannot silently drift.
- Flash messages and validation strings in `app/Http/Controllers/Admin/*` are also `__()`-wrapped with entries in `en.json`.

## Multi-location attendance
- `employee_work_locations` (pivot: `is_primary`, `valid_from`, `valid_to`) holds every location an employee may punch from. `Employee::locations()` is the pivot relation; `Employee::workLocation` stays the reporting/default location.
- `AttendanceService::locationsFor()` returns the assigned set (active + currently valid, primary first) and falls back to the primary location when the pivot is empty. `checkIn`/`checkOut` resolve the nearest assigned location, so a punch is accepted from any assigned site inside its own geofence — never from an unassigned one.
- Admin UI: `GET admin/transfers/locations` (`EmployeeLocationController@index`) renders the assignment matrix; `POST admin/transfers/locations/{employee}` (`@sync`) replaces the pivot rows in one transaction and keeps the primary location in sync with `employees.work_location_id`.
- API `GET /api/v1/attendance/today` returns `work_locations[]` (id, name, lat/lng, radius_m, is_primary) next to the legacy single `work_location` object. The Flutter `AttendanceState.workLocation` getter picks the nearest allowed location from the device fix (primary while no fix exists) and blocks `checkIn` client-side when outside every geofence; the server still re-validates.
- Route actions must match controller method names — `Route::get(..., [X::class, 'index'])` broke silently as a 500 (`BadMethodCallException`) when the method was named `locations`.

## Geofence shapes (circle / polygon)
- `work_locations.geofence_type` (`circle|polygon`) + `geofence_polygon` (JSON `[[lat,lng],…]`, ≥3 vertices). Polygon rows keep `latitude`/`longitude` at the vertex centroid and `geofence_radius_m` at the farthest vertex, so map widgets and legacy readers still work.
- `App\Support\Geo` owns the math: `pointInPolygon()` (ray casting), `distanceToPolygonMeters()` (0 inside, min edge distance outside), `polygonAreaSqm()`. `WorkLocation::containsPoint()`/`geofencePayload()` switch on `geofence_type`.
- `AttendanceService::resolveLocation()` rejects with `outside_geofence` and `context.geofence = 'polygon'` when the nearest assigned site is a polygon the fix sits outside of.
- Admin UI: `admin/partials/location-picker.blade.php` toggles circle/polygon tabs, draws vertices on Leaflet, writes the hidden `geofence_polygon` field; `locations-map-live.blade.php` renders polygons and the computed area on index/show.
- Flutter mirrors the math in `lib/core/utils/geo.dart` (`pointInPolygon`), used by `AttendanceState` (nearest-location pick) and the attendance/profile screens. The server stays authoritative.
- Tests: `tests/Feature/PolygonGeofenceTest.php`, `mobile/test/geo_test.dart`.

## Employee form & bulk import
- Work locations are assigned inline: the form renders one checkbox row per location plus a `primary_location_id` radio (`locations_submitted=1` marks that the block was posted, so clearing every checkbox really detaches all sites). `EmployeeLocationAssigner::sync()` is the single writer for `employee_work_locations` + `employees.work_location_id` and is shared with `/admin/transfers/locations`. Import format is detected from the client extension and, when missing, from the file signature (uploaded temp paths have no extension) — CSV also sniffs BOM/bidi marks, Windows-1256 and `;`/tab delimiters. `termination_date` and `national_id` are no longer collected or displayed anywhere (the column is dropped by `2026_12_21_160000_drop_national_id_from_employees_table`); identity is keyed on `employee_number`, which is also the import template's first column and match key.
- The employee form keeps only core identity + org fields; `national_id`, `birth_date`, schedule timing fields (`daily_hours`, `start_time`, `end_time`, `grace_minutes`) and the schedule picker are gone — timings come from the resolved work schedule, and the DB defaults (8h / 08:00–16:00) apply on create.
- `department_id` / `job_position_id` default to the first department/position in the select; `EmployeeController::validated()` fills them with `??=` when a request omits them.
- `+` buttons next to «القسم» / «المسمى الوظيفي» open a quick-add modal backed by `POST admin/departments/quick` and `POST admin/job-positions/quick` (JSON `{id,name}`, gated by `departments.create` / `job-positions.create`). Codes are slugged and de-duplicated in `uniqueCode()`.
- Bulk import: `/admin/employees/import` (`Admin\EmployeeImportController` + `App\Services\Employees\EmployeeImporter`). XLSX/CSV upload, header aliases in Arabic and English, upsert keyed on `employee_number`, per-row transactions, report (`rows/created/updated/skipped/errors`) flashed as `import_report`. Defaults for department/position/location/type/status/hire date fill any cell a row leaves empty. Template download generates an XLSX with a sample row and an allowed-values sheet.
- Tests: `tests/Feature/EmployeeImportTest.php`, `tests/Feature/EmployeeQuickCreateTest.php`, `tests/Feature/EmployeeMultiLocationFormTest.php`.

## Leave balance guards
- `LeaveBalanceService::requestedQuantity()` derives `[quantity, unit]` from `days`/`hours` once; `deductForRequest()` throws `InvalidArgumentException` when the derived minutes are `<= 0`, so a zero-duration request can never write a `leave_balance_transactions` row with a null `quantity` (that used to surface as a MySQL integrity 500 on approve).
- `LeaveRequestService::submit()` rejects day-based requests whose period contains no working days (weekend/holiday only) with a `LeaveException`.
- `LeaveRequestController` catches `LeaveException|InvalidArgumentException` on approve/reject — balance errors become a flash error, not a 500.

## Admin form validation (client side)

- `resources/views/admin/layout.blade.php` installs a blocking validator on every `main.content form`: it sets `novalidate`, adds a red `*` to the label of each `[required]` control, and on submit marks empty/invalid fields (`.is-invalid` + `.field-error` text), inserts a `.form-alert` summary naming the missing fields, then focuses and scrolls to the first one.
- The summary clears as soon as every required field becomes valid. Server-side errors render as a full list (not just `first()`).
- New forms must mark server-required inputs with `required` to get this UX; server rules remain the source of truth.
- Styles live in `public/ui/assets/app.css` (`.req`, `.is-invalid`, `.field-error`, `.form-alert`).

## Environment bootstrap (fresh container)
`/usr/local/bin/php` may be missing after a runtime reset; reinstall and restart services before running anything:

```bash
sudo apt-get update
sudo apt-get install -y php-cli php-mbstring php-xml php-curl php-zip php-bcmath php-mysql php-intl php-sqlite3 mariadb-server openjdk-21-jdk-headless
sudo -u mysql /usr/sbin/mariadbd --datadir=/workspace/project/.runtime/mysql --socket=/tmp/mysqld.sock --port=3306 --bind-address=127.0.0.1 --skip-log-bin &
sudo mariadb --socket=/tmp/mysqld.sock -e "CREATE DATABASE IF NOT EXISTS maggadit_hr CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'maggadit'@'127.0.0.1' IDENTIFIED BY 'maggadit_dev_2026'; GRANT ALL ON maggadit_hr.* TO 'maggadit'@'127.0.0.1';"
php artisan migrate:fresh --seed --force
php artisan serve --host=0.0.0.0 --port=12000
```

If `.runtime/mysql` fails with `Tablespace … was not found`, move it aside (`mysql.broken-<ts>`) and run `sudo mariadb-install-db --user=mysql --datadir=/workspace/project/.runtime/mysql`.
The shell may export a stale `APP_NAME`, which wins over `.env` — export the right value (`export APP_NAME="Maggadit Attendance"`) before starting the server.
Android release builds need `JAVA_HOME=/usr/lib/jvm/java-21-openjdk-amd64 ANDROID_HOME=/workspace/android-sdk`.

## Bulk selection, confirmation dialogs & FCM operations
- Every admin list table uses `resources/views/admin/partials/{bulk-delete,bulk-select-all,bulk-checkbox}.blade.php`. The hidden delete form holds `ids[]`; checkboxes/“select all” use the `form` attribute (`formId` e.g. `bulk-holidays`). Controllers use `Admin\Concerns\BulkDeletes::bulkIds()` + `bulkSummary()` and expose `bulkDestroy()` (or `bulkDestroyEvents()` / `bulkDestroy` with custom guards). Bulk routes (`DELETE admin/<resource>/bulk`) must stay declared before `{id}` DELETE routes. Rows that are linked/protected are skipped and counted; soft-deletable models use `assertSoftDeleted` in tests.
- `resources/views/admin/layout.blade.php` owns the global confirm modal (`#confirm-modal`). Any form with `data-confirm="..."` (optional `data-confirm-title`) is intercepted and asks before submit; links/buttons can also use the same attributes. Delete partials (`admin/partials/delete-form.blade.php`) already set `data-confirm`; add it to approvals, rejections, balance charges, role edits, imports and any other state-changing form.
- FCM: `PushSender` reads `services.fcm.service_account` (env JSON/path) and falls back to `storage/app/private/fcm-service-account.json`, which is written by `POST admin/notifications/fcm` (`NotificationController@updateFcm`, requires `settings.manage`, audited, cache `fcm.access_token` cleared). The notifications page shows configuration status + `device_tokens` count. `PushSender::stringData()` filters FCM `data` to scalar values.
- Mobile push: `PushService.start()` isolates Firebase init, local-notification init, permission requests and listeners; `syncToken()` registers the token (or the pending token) with retry on login (`AuthState`) and app resume (`_RootGateState` lifecycle observer). API login accepts optional `fcm_token`/`platform` and upserts `device_tokens`. FCM external notifications require the service-account JSON configured; the web build at `/app/` does not register FCM tokens.
- Tests: `tests/Feature/BulkDeleteTest.php`, `tests/Feature/FcmTokenTest.php`.

## Clean seed & role management
- `DatabaseSeeder` now calls only `RolesAndPermissionsSeeder`; all demo seeders (`DemoDataSeeder`, `LeaveTypeSeeder`, `OfficialHolidaySeeder`, `WorkScheduleSeeder`, `AttendancePermissionTypeSeeder`, `AttendanceDemoSeeder`, `LeaveRequestDemoSeeder`, `NotificationSeeder`) were removed. A fresh `migrate:fresh --seed` produces 72 permissions, the 6 default roles, and exactly one active user (`admin@maggadit.ly` / `password`, overridable with `ADMIN_NAME` / `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`). The admin receives the `super_admin` role plus every permission directly and can change the password after login.
- Roles UI supports create/edit/delete: `GET admin/roles/create` (`roles.create`), `POST admin/roles` (name regex letters/numbers/_/-, optional permissions), `DELETE admin/roles/{role}` (`roles.delete`; blocked for `super_admin` and roles with users). Permissions are assigned via the existing matrix (`PUT admin/roles/{role}`). Views: `admin/roles/{index,create,edit}.blade.php`.
- Tests: `tests/Feature/CleanSeedAndRolesTest.php` asserts the minimal seed and role lifecycle; `AttendancePermissionTest` creates its own permission-type fixtures instead of seeding.

## Announcement apply idempotency
- `LeaveAnnouncementService::apply()` locks the announcement row (`lockForUpdate`) and inserts attendance rows with `insertOrIgnore` on `(employee_id, work_date)` instead of exists-then-create. This fixes `attendance_records_employee_id_work_date_unique` 500s from double-clicked/concurrent Apply requests and from soft-deleted rows that still own the unique key.
- Announcement balance deductions write a `leave_balance_transactions.period_key` of `announcement-{id}` and skip if that key already exists, so reapplying never deducts twice.
- Regression tests in `tests/Feature/LeaveAnnouncementTest.php`: `test_reapplying_announcement_is_idempotent_and_never_double_deducts`, `test_soft_deleted_attendance_row_does_not_block_or_duplicate_apply`.

