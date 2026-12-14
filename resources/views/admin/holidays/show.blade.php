@extends('admin.layout')
@section('title', __('عطلة رسمية'))
@section('crumb', __('العطلات الرسمية / عرض'))
@section('page', 'holidays')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ $holiday->name_ar }}</h1><p class="page-desc">{{ $holiday->name_en }}</p></div>
    <div class="page-actions">
      <a class="btn btn-primary" href="{{ route('admin.holidays.edit', $holiday) }}">{{ __('تعديل') }}</a>
      @can('holidays.delete')
        @include('admin.partials.delete-form', [
          'action' => route('admin.holidays.destroy', $holiday),
          'confirm' => __('حذف العطلة الرسمية').' '.$holiday->name_ar.'؟',
          'buttonClass' => 'btn btn-outline is-danger',
        ])
      @endcan
      <a class="btn btn-ghost" href="{{ route('admin.holidays.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>
  <div class="card">
    <div class="card-body">
      <div class="form-grid three">
        <div><div class="stat-label">{{ __('من تاريخ') }}</div><div class="mono">{{ $holiday->start_date?->format('Y-m-d') }}</div></div>
        <div><div class="stat-label">{{ __('إلى تاريخ') }}</div><div class="mono">{{ $holiday->end_date?->format('Y-m-d') }}</div></div>
        <div><div class="stat-label">{{ __('عدد الأيام') }}</div><div class="mono">{{ $holiday->start_date?->diffInDays($holiday->end_date) + 1 }}</div></div>
        <div><div class="stat-label">{{ __('النوع') }}</div><div>{{ ['public' => __('رسمية'), 'religious' => __('دينية'), 'national' => __('وطنية'), 'company' => __('الشركة')][$holiday->type] ?? $holiday->type }}</div></div>
        <div><div class="stat-label">{{ __('المواقع') }}</div><div>{{ $holiday->applies_to_all_locations ? __('جميع المواقع') : $holiday->workLocations->pluck('name_ar')->join(__('، ')) }}</div></div>
        <div><div class="stat-label">{{ __('تتكرر سنوياً') }}</div><div>{{ $holiday->repeats_annually ? __('نعم') : __('لا') }}</div></div>
        <div><div class="stat-label">{{ __('الحالة') }}</div><div>{{ $holiday->is_active ? __('مفعّلة') : __('موقوفة') }}</div></div>
        <div><div class="stat-label">{{ __('ملاحظات') }}</div><div>{{ $holiday->notes ?? '—' }}</div></div>
      </div>
    </div>
  </div>
@endsection
