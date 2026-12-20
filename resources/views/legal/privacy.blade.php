@extends('legal.layout')

@section('title', 'سياسة الخصوصية')
@section('subtitle', 'آخر تحديث: ديسمبر 2026')

@section('content')
  <span class="pill">{{ config('app.name') }}</span>
  <h1>سياسة الخصوصية</h1>
  <p class="muted">تنطبق هذه السياسة على تطبيق الموظفين ولوحة التحكم التابعة لشركة ماغاديت للصناعات الغذائية.</p>

  <h2>1. من نحن</h2>
  <p>
    المتحكم في البيانات هو شركة ماغاديت للصناعات الغذائية ("الشركة"). تُستخدم البيانات لأغراض إدارة الحضور
    والانصراف والإجازات وشؤون الموظفين فقط.
  </p>

  <h2>2. البيانات التي نجمعها</h2>
  <ul>
    <li>بيانات الموظف: الاسم، الرقم الوظيفي، البريد الإلكتروني، رقم الهاتف، الرقم الوطني (اختياري)، القسم، المسمى الوظيفي، موقع العمل.</li>
    <li>بيانات الحضور: وقت تسجيل الحضور والانصراف، إحداثيات GPS لحظة التسجيل، المسافة عن موقع العمل، دقة الإشارة، طراز الجهاز.</li>
    <li>بيانات الإجازات: الطلبات، الأرصدة، المرفقات التي تختار إرفاقها.</li>
    <li>بيانات تقنية: رمز الجهاز المستخدم لإرسال إشعارات التطبيق، وسجلات الدخول لأغراض الأمان والتدقيق.</li>
  </ul>

  <h2>3. الموقع الجغرافي</h2>
  <p>
    يُقرأ موقعك فقط في اللحظة التي تضغط فيها زر تسجيل الحضور أو الانصراف، ولغرض التحقق من وجودك داخل نطاق
    موقع العمل. لا يتتبع التطبيق موقعك في الخلفية ولا يجمعه بشكل مستمر، ويمكنك رفض إذن الموقع — عندها يتعذر
    تسجيل الحضور من التطبيق ويُطلب منك مراجعة الموارد البشرية.
  </p>

  <h2>4. أغراض الاستخدام</h2>
  <ul>
    <li>احتساب الحضور والتأخير وساعات العمل الإضافية وإدارة الإجازات والأرصدة.</li>
    <li>إعداد التقارير الإدارية ومساندة الرواتب وفق سياسات الشركة.</li>
    <li>إرسال إشعارات تتعلق بالحضور والإجازات.</li>
    <li>الامتثال للالتزامات القانونية والتنظيمية.</li>
  </ul>

  <h2>5. المشاركة</h2>
  <p>
    لا نبيع بياناتك. تُشارك البيانات فقط مع مزودي الخدمة التقنية (الاستضافة وقاعدة البيانات) أو مع الجهات
    المختصة عند وجود التزام قانوني.
  </p>

  <h2>6. الحفظ والحماية</h2>
  <p>
    تُحفظ البيانات طوال مدة العلاقة الوظيفية وبعدها وفق مدة الاحتفاظ المعتمدة في سياسة الشركة والأنظمة
    المعمول بها. تُنقل البيانات عبر اتصال مشفّر (HTTPS)، والوصول إليها محصور بأدوار صلاحيات محددة، وتُسجَّل
    العمليات الحساسة في سجل التدقيق.
  </p>

  <h2>7. حقوقك</h2>
  <p>
    يمكنك طلب الاطلاع على بياناتك أو تصحيحها أو طلب حذفها من خلال الموارد البشرية على البريد:
    <a href="mailto:{{ config('hr.brand.legal_email') }}">{{ config('hr.brand.legal_email') }}</a>
    @if (config('hr.brand.legal_phone'))
      · {{ config('hr.brand.legal_phone') }}
    @endif
  </p>

  <h2>8. الأطفال</h2>
  <p>التطبيق مخصص لموظفي الشركة فقط ولا يستخدمه الأطفال.</p>

  <h2>9. التعديلات</h2>
  <p>قد نحدّث هذه السياسة، وسيُنشر أي تغيير على هذه الصفحة مع تاريخ التحديث.</p>

  <div class="divider"></div>

  <div class="en">
    <h2>Privacy Policy (English)</h2>
    <p>
      {{ config('app.name') }} is used by employees of Maggadit for Food Industries to record attendance and
      manage leaves. We collect employee master data, attendance times, GPS coordinates captured only at the
      moment you tap check-in or check-out, the distance to your work location, GPS accuracy, device model,
      leave requests and the device token used for app notifications.
    </p>
    <p>
      Location is read only while you punch in or out, to verify that you are inside your work location's
      geofence. There is no background location tracking. Data is used for attendance, leave balances,
      HR reporting and legal compliance, is never sold, is transferred over HTTPS, and is kept according to
      company retention policy. You may request access, correction or deletion by contacting
      <a href="mailto:{{ config('hr.brand.legal_email') }}">{{ config('hr.brand.legal_email') }}</a>.
    </p>
  </div>
@endsection
