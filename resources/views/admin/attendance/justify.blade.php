@extends('admin.layout')
@section('title', __('تبرير تأخير'))
@section('crumb', __('سجلات الحضور / تبرير'))
@section('page', 'attendance')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('تبرير تأخير:') }} {{ $record->employee?->full_name_ar }}</h1>
      <p class="page-desc">{{ __('تاريخ') }} {{ $record->work_date?->format('Y-m-d') }} · {{ __('التأخير المسجّل') }} {{ (int) ($record->raw_late_minutes ?? $record->late_minutes) }} {{ __('دقيقة') }}@if ($record->justified_minutes > 0) · {{ __('مبرّر سابقاً') }} {{ (int) $record->justified_minutes }} {{ __('دقيقة') }}@endif</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="{{ route('admin.attendance.show', $record) }}">{{ __('رجوع للسجل') }}</a>
    </div>
  </div>
  <div class="card" style="max-width:800px"><div class="card-body">
    <form method="POST" action="{{ route('admin.attendance.justify', $record) }}" data-confirm="{{ __('حفظ تبرير التأخير وتحديث سجل الحضور؟') }}">
      @csrf
      <div class="form-grid two">
        <div class="field">
          <label>{{ __('الدقائق المبرَّرة') }}</label>
          <input class="input mono" type="number" name="minutes" min="1" max="{{ (int) ($record->raw_late_minutes ?? $record->late_minutes) }}" value="{{ old('minutes', (int) ($record->raw_late_minutes ?? $record->late_minutes)) }}" required>
        </div>
        <div class="field">
          <label>{{ __('سبب التبرير') }}</label>
          <input class="input" name="reason" value="{{ old('reason') }}" placeholder="{{ __('عطل مروري، مهمة عمل، عذر مقبول…') }}" required>
        </div>
      </div>
      <div class="row mt-16">
        <button class="btn btn-primary" type="submit">{{ __('حفظ التبرير') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.attendance.show', $record) }}">{{ __('إلغاء') }}</a>
      </div>
    </form>
  </div></div>
@endsection
