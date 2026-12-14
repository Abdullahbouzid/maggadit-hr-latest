@extends('admin.layout')
@section('title', __('سجل نقل'))
@section('crumb', __('التنقلات / عرض'))
@section('page', 'transfers')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('نقل:') }} {{ $transfer->employee?->full_name_ar }}</h1><p class="page-desc mono">{{ $transfer->employee?->employee_number }} · {{ $transfer->transferred_at?->format('Y-m-d') }}</p></div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.employees.show', $transfer->employee) }}">{{ __('ملف الموظف') }}</a>
      @can('employees.transfer')
        @include('admin.partials.delete-form', [
          'action' => route('admin.transfers.destroy', $transfer),
          'confirm' => __('حذف سجل النقل وإرجاع الموقع السابق للموظف؟'),
          'buttonClass' => 'btn btn-outline is-danger',
        ])
      @endcan
      <a class="btn btn-ghost" href="{{ route('admin.transfers.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>
  <div class="card">
    <div class="card-body">
      <div class="form-grid three">
        <div><div class="stat-label">{{ __('من موقع') }}</div><div>{{ $transfer->fromLocation?->name_ar ?? '—' }}</div></div>
        <div><div class="stat-label">{{ __('إلى موقع') }}</div><div><b>{{ $transfer->toLocation?->name_ar ?? '—' }}</b></div></div>
        <div><div class="stat-label">{{ __('تاريخ النقل') }}</div><div class="mono">{{ $transfer->transferred_at?->format('Y-m-d') }}</div></div>
        <div><div class="stat-label">{{ __('السبب') }}</div><div>{{ $transfer->reason ?? '—' }}</div></div>
        <div><div class="stat-label">{{ __('بواسطة') }}</div><div>{{ $transfer->createdBy?->name ?? '—' }}</div></div>
        <div><div class="stat-label">{{ __('القسم') }}</div><div>{{ $transfer->employee?->department?->name_ar ?? '—' }}</div></div>
      </div>
    </div>
  </div>
@endsection
