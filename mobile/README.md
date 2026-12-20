# Maggadit Attendance — Employee App (Flutter)

Employee-facing app for attendance, leave requests and notifications.

## Backend

Native builds talk to the production API by default:

```
https://attendance.maggadit-projects.com/api/v1
```

The value lives in `lib/core/api/api_config.dart` (`kDefaultApiBaseUrl`). Override it at build time without editing code:

```
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:12000/api/v1      # Android emulator
flutter run --dart-define=API_BASE_URL=http://127.0.0.1:12000/api/v1     # iOS simulator
```

Web builds are served by Laravel at `/app/` and call the same origin (`Uri.base.origin`), so they follow whatever domain serves the panel — no CORS involved.

## Build

```
flutter pub get
flutter analyze
flutter build apk --release                 # Android
flutter build ipa --release                 # iOS
flutter build web --release --base-href=/app/   # then copy build/web to ../public/app
```

## Login

Employees sign in with their employee number (`MGD-0001`) and password. Tokens are issued by Laravel Sanctum and stored locally.
