@extends('admin.layout')

@section('title', __('إعدادات النظام'))
@section('crumb', __('إعدادات النظام'))
@section('page', 'settings')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('إعدادات النظام') }}</h1>
      <p class="page-desc">{{ __('كل إعداد مشروح بالعربية والإنجليزية حسب لغة الواجهة. القيم تُقرأ من ملف الإعدادات وتُطبَّق على الخادم.') }}</p>
    </div>
  </div>

  @foreach ($groups as $key => $group)
    <div class="card mb-16">
      <div class="card-head">
        <div>
          <div class="card-title">{{ $group['title'] }}</div>
          <div class="card-sub">{{ $group['description'] }}</div>
        </div>
        <span class="badge b-neutral mono">{{ $key }}</span>
      </div>
      <div class="card-body">
        @foreach ($group['items'] as $item)
          <div class="kpi-row" style="align-items:flex-start;gap:24px;padding:12px 0;border-bottom:1px solid var(--line)">
            <div style="flex:1;min-width:0">
              <div style="font-weight:600">{{ $item['label'] }}</div>
              <div class="small muted mt-8">{{ $item['help'] }}</div>
              <div class="mono muted" style="font-size:10.5px;margin-top:4px">{{ $item['key'] }}</div>
            </div>
            <div class="num small" style="min-width:140px;text-align:end">
              <b>{{ \App\Support\SettingsCatalog::format(data_get(config('hr'), $item['key']), $item['type']) }}</b>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  @endforeach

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
