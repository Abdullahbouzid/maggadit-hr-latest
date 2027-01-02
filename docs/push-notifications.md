# Push notifications (FCM)

The Flutter app ships with `firebase_core`, `firebase_messaging` and
`flutter_local_notifications` wired through `PushService`
(`mobile/lib/core/notifications/push_service.dart`). The service stays dormant
when Firebase config is missing, so debug builds and CI need no credentials.

## 1. Firebase project

1. Create a Firebase project (or reuse the company one) and add the Android app
   `ly.maggadit.maggadit_hr` and the iOS app `com.maggadit.attendance`.
2. Download `google-services.json` and place it at
   `mobile/android/app/google-services.json` (already installed for project
   `ly-maggadit-maggadit-hr`, Android package `ly.maggadit.maggadit_hr`). The
   file is git-ignored and excluded from the public source archive, so each
   build machine needs its own copy.
3. Download `GoogleService-Info.plist` and add it to the Xcode target
   (`mobile/ios/Runner/`). `AppDelegate.swift` calls `FirebaseApp.configure()`
   only when the plist is bundled.

The Google Services Gradle plugin is applied conditionally in
`mobile/android/app/build.gradle.kts`; once `google-services.json` exists the
plugin runs automatically.

## 2. iOS capabilities

- Enable **Push Notifications** and **Background Modes → Remote notifications**
  in Xcode. `Info.plist` already declares `UIBackgroundModes: remote-notification`.
- Upload an APNs authentication key (.p8) in Firebase → Cloud Messaging.

## 3. Laravel backend

The backend sends FCM HTTP v1 messages via `App\Services\Notifications\PushSender`
and `NotificationService`. Set these env values:

```dotenv
FCM_PROJECT_ID=your-firebase-project-id
FCM_SERVICE_ACCOUNT='{"type":"service_account","project_id":"...","private_key":"..."}'
```

`FCM_SERVICE_ACCOUNT` is the full service-account JSON on one line. Without
credentials the in-app notification is still stored and `push.skipped.not_configured`
is logged. Unregistered tokens returned by FCM are deleted automatically.

To generate the service account: Firebase Console → Project settings → Service
accounts → **Generate new private key**, then flatten the downloaded JSON onto
one line (for example `python3 -c "import json;print(json.dumps(json.load(open('key.json'))))"`)
and paste it as `FCM_SERVICE_ACCOUNT`. This key is server-side secret — never
commit it or add it to the mobile app. `google-services.json` alone only lets
the app register for pushes; it cannot send them.

Current project: `FCM_PROJECT_ID=ly-maggadit-maggadit-hr` (set in `.env`).

Alternatively, paste the service-account JSON from the admin panel:
**Admin → الإشعارات → إشعارات FCM الخارجية**. It is validated, stored at
`storage/app/private/fcm-service-account.json` (outside `public/`, chmod 600)
and used automatically when `FCM_SERVICE_ACCOUNT` is empty. The same card shows
whether FCM is configured, how many devices are registered, and the latest
registered devices. Only users with `settings.manage` can save the key.

## 4. Behaviour in the app

- **First launch:** `maybeAskNotificationPermission()` (wired in `_RootGate`)
  shows an explanation dialog once per install (flag `push_permission_prompted_v1`)
  and then triggers the OS permission dialog via `PushService.requestPermission()`.
  Android 13+ `POST_NOTIFICATIONS` and iOS alert/badge/sound are requested.
- After sign-in `AuthState` calls `PushService.syncToken()` then `start()`: the
  FCM token is fetched and registered with `POST /api/v1/device-tokens` before
  the OS permission prompt, so a denied/blocked permission or a local-notification
  error never blocks registration. Refreshed tokens re-register automatically,
  failed registrations are kept pending and retried on login and when the app
  resumes (`WidgetsBindingObserver` in `app.dart`). The login API also accepts an
  optional `fcm_token` + `platform` and upserts it in the same request.
- Web builds (`/app/`) cannot receive FCM without a Firebase web app + VAPID
  key; device tokens are registered by the Android/iOS app only.
- Foreground messages are promoted to local heads-up notifications on the
  high-importance channel `maggadit_attendance` (`Importance.max`,
  visibility `public`, so they appear on the lock screen).
- Background/terminated messages with a `notification` block are drawn by the OS
  using the same default channel declared in `AndroidManifest.xml`.
- On sign-out `PushService.stop()` removes the token from the server so a shared
  device stops receiving the previous employee's notifications.
- FCM payloads use `notification` (title/body) plus `data.type`
  (`attendance`, `leave`, `balance`, `announcement`, `info`, ...) and data
  fallbacks `title`/`body`.
- **Announcements:** publishing a leave announcement from the admin panel sends
  an in-app row and an external FCM notification (sound + lock-screen channel)
  to every targeted employee, even when `marks_attendance` is off. A
  `notified_at` timestamp guarantees it is sent once per announcement.

## 5. Testing

1. Install a build on a physical device, sign in, allow notifications.
2. Confirm the token row exists in `device_tokens`.
3. Trigger a notification server-side, for example check-in via the API or an
   announcement from the admin panel.
4. Verify the banner appears in foreground, background and terminated states.
