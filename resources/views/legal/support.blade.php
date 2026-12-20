@extends('legal.layout')

@section('title', 'الدعم')
@section('subtitle', 'مساعدة الموظفين')

@section('content')
  <span class="pill">{{ config('app.name') }}</span>
  <h1>الدعم والمساعدة</h1>
  <p class="muted">للاستفسارات المتعلقة بالحضور والإجازات والحساب الوظيفي.</p>

  <h2>التواصل</h2>
  <ul>
    <li>البريد الإلكتروني: <a href="mailto:{{ config('hr.brand.legal_email') }}">{{ config('hr.brand.legal_email') }}</a></li>
    @if (config('hr.brand.legal_phone'))
      <li>الهاتف: {{ config('hr.brand.legal_phone') }}</li>
    @endif
    <li>أوقات العمل: الأحد – الخميس، 08:00 – 16:00</li>
    <li>لوحة التحكم: <a href="{{ config('app.url') }}/login">{{ config('app.url') }}/login</a></li>
  </ul>

  <h2>أسئلة شائعة</h2>
  <p><strong>لا يظهر زر تسجيل الحضور:</strong>
    تأكد من تشغيل خدمة الموقع ومنح الإذن للتطبيق، ثم أعد فتح الشاشة. إذا كنت خارج نطاق موقع العمل فلن يُفعَّل الزر.</p>
  <p><strong>رسالة "خارج نطاق العمل":</strong>
    يعني أن المسافة بينك وبين موقع العمل أكبر من النطاق المسموح. اقترب من الموقع أو راجع الموارد البشرية لتسجيل حضور يدوي مع السبب.</p>
  <p><strong>نسيت كلمة المرور:</strong>
    تُعاد كلمة المرور من قبل الموارد البشرية أو مدير النظام.</p>
  <p><strong>لا تصلني الإشعارات:</strong>
    تأكد من السماح بإشعارات التطبيق في إعدادات الهاتف ومن تسجيل الدخول من جديد.</p>

  <div class="divider"></div>
  <div class="en">
    <h2>Support (English)</h2>
    <p>
      For questions about attendance, leaves or your employee account, contact
      <a href="mailto:{{ config('hr.brand.legal_email') }}">{{ config('hr.brand.legal_email') }}</a>.
      Working hours: Sunday–Thursday, 08:00–16:00.
      Web console: <a href="{{ config('app.url') }}/login">{{ config('app.url') }}/login</a>.
    </p>
  </div>
@endsection
