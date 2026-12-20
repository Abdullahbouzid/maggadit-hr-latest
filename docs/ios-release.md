# نشر تطبيق Maggadit Attendance على iOS

دليل عملي لبناء نسخة iOS ورفعها إلى TestFlight ثم App Store، مع قائمة الامتثال لسياسات المراجعة.

## 1. ما هو مُجهَّز مسبقًا في المستودع

| العنصر | القيمة / الملف |
|---|---|
| Bundle Identifier | `com.maggadit.attendance` (`ios/Runner.xcodeproj`) |
| اسم التطبيق على الشاشة | `Maggadit Attendance` (`CFBundleDisplayName`) |
| اسم الحزمة القصير | `Maggadit` (`CFBundleName`) |
| الحد الأدنى للنظام | iOS 13+ (افتراضي Flutter) |
| إذن الموقع | `NSLocationWhenInUseUsageDescription` (عربي + إنجليزي) — بدون تتبع في الخلفية |
| تصريح التشفير | `ITSAppUsesNonExemptEncryption = false` (HTTPS قياسي فقط) |
| Privacy Manifest | `ios/Runner/PrivacyInfo.xcprivacy` ومُسجَّل في مشروع Xcode |
| أيقونات التطبيق | مولّدة من `assets/branding/app_icon.png` بكل المقاسات |
| شاشة الإقلاع | خلفية `#494C53` + شعار `logo-mark-white` |
| صفحة الخصوصية | `https://attendance.maggadit-projects.com/privacy` |
| صفحة الدعم | `https://attendance.maggadit-projects.com/support` |
| قالب التصدير | `mobile/ios/ExportOptions.plist` |

> البناء والتوقيع يحتاجان **macOS + Xcode**. لا يمكن إنتاج IPA على Linux؛ ما تم تجهيزه هو مشروع iOS كامل جاهز للبناء على جهاز Mac.

## 2. المتطلبات

1. جهاز Mac (macOS 14+ مُفضَّل) و**Xcode 15.3+**.
2. عضوية **Apple Developer Program** (حساب Organization، 99$/سنة) — تتيح App Store Connect وTestFlight.
3. `flutter pub get` بعد سحب المستودع، ثم `cd ios && pod install` (يُنفَّذ تلقائيًا أثناء البناء).
4. إنشاء التطبيق في [App Store Connect](https://appstoreconnect.apple.com) → My Apps → **+ New App**:
   - Platform: iOS
   - Name: `Maggadit Attendance`
   - Primary Language: Arabic
   - Bundle ID: `com.maggadit.attendance`
   - SKU: `maggadit-attendance`

## 3. إعداد التوقيع (مرة واحدة)

1. افتح `mobile/ios/Runner.xcworkspace` في Xcode.
2. اختر Target **Runner** → تبويب **Signing & Capabilities**:
   - Team: فريق الشركة.
   - Automatically manage signing ✅.
   - Bundle Identifier: `com.maggadit.attendance`.
3. إن أردت **Push Notifications** لاحقًا: أضف Capability باسم Push Notifications + Background Modes → Remote notifications، ثم ارفع **APNs Key** في App Store Connect → Keys، وضع `GoogleService-Info.plist` في `ios/Runner/` بعد ربط Firebase.
4. (اختياري) أضف `ExportOptions.plist` قيمة `teamID` من صفحة Membership في بوابة المطورين.

## 4. بناء نسخة الرفع

```bash
cd mobile
flutter clean && flutter pub get

# رقم الإصدار: يزيد build-number في كل رفع (1, 2, 3 ...)
flutter build ipa --release \
  --build-name=1.0.0 \
  --build-number=1 \
  --dart-define=API_BASE_URL=https://attendance.maggadit-projects.com/api/v1 \
  --export-options-plist=ios/ExportOptions.plist
```

الناتج: `build/ios/ipa/maggadit_attendance.ipa`.

ملاحظات:
- التطبيق الافتراضي للبناءات الأصلية يتصل بـ `https://attendance.maggadit-projects.com/api/v1` (انظر `lib/core/api/api_config.dart`)، لذا `--dart-define` للتأكيد فقط.
- يمكن إضافة `--obfuscate --split-debug-info=build/symbols` لتقليل قابلية قراءة كود Dart، مع الاحتفاظ بمجلد الرموز لتحليل الأعطال.

بديل عبر Xcode: افتح المشروع → اختر **Any iOS Device (arm64)** → Product → **Archive** → Distribute App → **App Store Connect** → Upload.

## 5. الرفع والاختبار

1. **Upload**: استخدم تطبيق **Transporter** (من App Store) أو Xcode Organizer، أو:
   ```bash
   xcrun altool --upload-app -f build/ios/ipa/maggadit_attendance.ipa \
     -t ios --apiKey "$ASC_KEY_ID" --apiIssuer "$ASC_ISSUER_ID"
   ```
   (مفاتيح API تُنشأ من App Store Connect → Users and Access → Integrations).
2. **TestFlight**: بعد المعالجة (5–15 دقيقة) أضف المختبرين الداخليين. للمختبرين الخارجيين يلزم **Beta App Review** أولًا.
3. **App Store**: املأ بيانات الإصدار ثم **Submit for Review**.

## 6. بيانات App Store Connect المطلوبة

| الحقل | القيمة المقترحة |
|---|---|
| Name (≤30) | `Maggadit Attendance` |
| Subtitle (≤30) | `حضور وانصراف وإجازات الموظفين` |
| Category | Business |
| Privacy Policy URL | `https://attendance.maggadit-projects.com/privacy` |
| Support URL | `https://attendance.maggadit-projects.com/support` |
| Age Rating | 4+ (لا يوجد محتوى مقيّد) |
| Demo account | `MGD-0001` / `password` (أو حساب مراجعة مخصص) — ضعه في **App Review Information** |
| Screenshots | 6.9" (1290×2796) و6.5" (1284×2778): الدخول، الرئيسية، شاشة الحضور، الإجازات، الإشعارات |

## 7. استبيان الخصوصية (App Privacy) — الإجابات المطابقة للملف

| الفئة | تُجمع؟ | مرتبطة بالمستخدم | التتبع | الغرض |
|---|---|---|---|---|
| Precise Location | نعم (لحظة البصم فقط) | نعم | لا | App Functionality |
| Name | نعم | نعم | لا | App Functionality |
| Email Address | نعم | نعم | لا | App Functionality |
| Phone Number | نعم | نعم | لا | App Functionality |
| User ID (الرقم الوظيفي) | نعم | نعم | لا | App Functionality |
| Photos / Contacts / Browsing / Diagnostics | لا | — | — | — |

Tracking: **لا** (لا إعلانات ولا مشاركة مع وسطاء بيانات) → لا حاجة لإذن ATT.
هذه الإجابات مطابقة لمحتوى `ios/Runner/PrivacyInfo.xcprivacy`؛ أي تغيير في البيانات المُجمَعة يجب أن يُحدَّث في الملفين معًا.

## 8. قائمة الامتثال لسياسات المراجعة

- **2.1 اكتمال التطبيق**: كل الوظائف تعمل مقابل خادم حقيقي، ويُرفَق حساب مراجعة صالح + خطوات واضحة.
- **4.2 الحد الأدنى من الوظائف**: التطبيق ليس غلافًا لموقع — يستخدم GPS للتحقق الجغرافي، إشعارات، وجلسة محفوظة.
- **5.1.1 الإذن والغرض**: الموقع **أثناء الاستخدام فقط**، مع نص سبب واضح؛ لا `Always` ولا `UIBackgroundModes: location`. رفض الإذن لا يُعطّل بقية التطبيق.
- **5.1.1(v) حذف الحساب**: الحسابات تُنشأ من الموارد البشرية وليست تسجيلًا ذاتيًا، فالمتطلب لا ينطبق. إن طلبت المراجعة ذلك، وضّح في App Review Information أن الحذف يتم بطلب إلى HR (`/support`)، أو أضف زر «طلب حذف الحساب» لاحقًا.
- **5.1.2 مشاركة البيانات**: لا بيع ولا مشاركة لأغراض إعلانية؛ السياسة منشورة على `/privacy`.
- **التشفير**: HTTPS فقط → `ITSAppUsesNonExemptEncryption=false` يمنع سؤال التصدير في كل رفع.
- **Privacy Manifest**: `PrivacyInfo.xcprivacy` يعلن واجهات API المطلوبة (UserDefaults، File Timestamp، Disk Space، System Boot Time) وأنواع البيانات المُجمَعة.
- **Sign in with Apple**: غير مطلوب (لا يوجد تسجيل دخول طرف ثالث).
- **الإشعارات**: تُطلب عبر `requestPermission` وقت الحاجة، وليست شرطًا لاستخدام التطبيق.

## 9. حدود تقنية يجب معرفتها

- **Mock GPS**: `geolocator` لا يكشف المواقع الوهمية على iOS (المتاح على Android). الحماية تبقى عبر الخادم: النطاق الجغرافي، دقة الإشارة، منع التكرار، وربط الجهاز والتوقيت.
- **الموقع في المحاكي**: Simulator لا يوفّر GPS حقيقيًا؛ استخدم Features → Location → Custom Location لاختبار النطاق.
- **رقم البناء**: App Store Connect يرفض نسخة بنفس `build-number`؛ ارفع الرقم في `pubspec.yaml` (`1.0.0+2`) أو عبر `--build-number`.

## 10. بدائل لجهاز Mac

- **GitHub Actions** (runner: `macos-14`): بناء + توقيع باستخدام Secrets (شهادة p12، profile، App Store Connect API key).
- **Codemagic / Bitrise**: يدعمان Flutter iOS ورفع TestFlight تلقائيًا.
- **Mac مستأجر (MacinCloud)**: مناسب لبناء يدوي متقطع.

## 11. أخطاء شائعة

| الخطأ | الحل |
|---|---|
| `No profiles for 'com.maggadit.attendance' were found` | فعّل App ID في بوابة المطورين واختر الفريق في Xcode |
| `Invalid bundle. The bundle at ... does not support the minimum OS Version` | وحّد `MinimumOSVersion` مع `ios/Podfile` (platform :ios, '13.0') |
| `Missing purpose string in Info.plist` | موجود بالفعل؛ تأكد أنك تبني من `mobile/ios` وليس نسخة قديمة |
| رفض بسبب «الموقع في الخلفية» | تأكد من عدم وجود `UIBackgroundModes` أو `NSLocationAlwaysUsageDescription` |
| رفض بسبب Privacy Manifest ناقص | تأكد أن `PrivacyInfo.xcprivacy` ضمن Copy Bundle Resources (مسجّل مسبقًا) |
