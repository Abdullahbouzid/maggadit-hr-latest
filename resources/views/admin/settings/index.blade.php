@extends('admin.layout')

@section('title', __('إعدادات النظام'))
@section('crumb', __('إعدادات النظام'))
@section('page', 'settings')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('إعدادات النظام') }}</h1>
      <p class="page-desc">{{ __('القيم الحالية لسياسات الحضور والإجازات والموقع الجغرافي') }}</p>
    </div>
  </div>

  <div class="grid g2 mb-16">
    <div class="card">
      <div class="card-head"><div class="card-title">{{ __('إعدادات الحضور') }}</div></div>
      <div class="card-body">
        @foreach (($settings['attendance'] ?? []) as $key => $value)
          <div class="kpi-row">
            <span class="small">{{ $key }}</span>
            <span class="num small"><b>{{ is_bool($value) ? ($value ? __('مفعّل') : __('معطّل')) : (is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value) }}</b></span>
          </div>
        @endforeach
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">{{ __('إعدادات الإجازات') }}</div></div>
      <div class="card-body">
        @foreach (($settings['leave'] ?? []) as $key => $value)
          <div class="kpi-row">
            <span class="small">{{ $key }}</span>
            <span class="num small"><b>{{ is_bool($value) ? ($value ? __('مفعّل') : __('معطّل')) : (is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value) }}</b></span>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head"><div class="card-title">{{ __('بيانات النظام') }}</div></div>
    <div class="card-body">
      <div class="form-grid three">
        <div class="field"><label>{{ __('اسم المؤسسة') }}</label><input class="input" value="ماغاديت للصناعات الغذائية" disabled></div>
        <div class="field"><label>{{ __('المنطقة الزمنية') }}</label><input class="input mono" value="{{ config('app.timezone') }}" disabled></div>
        <div class="field"><label>{{ __('اللغة') }}</label><input class="input" value="العربية (RTL) / English" disabled></div>
        <div class="field"><label>{{ __('عدد الموظفين') }}</label><input class="input mono" value="{{ $counts['employees'] }}" disabled></div>
        <div class="field"><label>{{ __('مواقع العمل') }}</label><input class="input mono" value="{{ $counts['locations'] }}" disabled></div>
        <div class="field"><label>{{ __('أنواع الإجازات') }}</label><input class="input mono" value="{{ $counts['leave_types'] }}" disabled></div>
        <div class="field"><label>{{ __('العطلات الرسمية') }}</label><input class="input mono" value="{{ $counts['holidays'] }}" disabled></div>
        <div class="field"><label>{{ __('سجلات الحضور') }}</label><input class="input mono" value="{{ $counts['attendance'] }}" disabled></div>
      </div>
    </div>
  </div>

  <div class="note">
    <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-shield-check"></use></svg>
    <div>{{ __('التحقق الجغرافي يتم على الخادم دائماً، وتوقيت الخادم هو المصدر الرسمي للوقت. أي تعديل يدوي يُسجَّل في سجل التدقيق مع المستخدم المنفّذ والسبب.') }}</div>
  </div>

  <div class="card mt-16">
    <div class="card-head"><div class="card-title">{{ __('الخصوصية والدعم') }}</div></div>
    <div class="card-body">
      <p class="muted">{{ __('روابط عامة تظهر لمستخدمي التطبيق وتُستخدم في متاجر التطبيقات.') }}</p>
      <div class="row gap-8 wrap">
        <a class="btn btn-ghost" href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">/privacy</a>
        <a class="btn btn-ghost" href="{{ route('legal.support') }}" target="_blank" rel="noopener">/support</a>
      </div>
    </div>
  </div>
@endsection
