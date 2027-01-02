@extends('admin.layout')
@section('title', __('تفاصيل الإذن'))
@section('crumb', __('الأذونات / تفاصيل'))
@section('page', 'permissions')

@php
  $badge = ['pending' => 'b-warning', 'approved' => 'b-success', 'rejected' => 'b-danger', 'cancelled' => 'b-neutral'];
@endphp

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $permission->type?->name_ar }}</h1>
      <p class="page-desc">{{ $permission->employee?->full_name_ar }} · {{ $permission->work_date->toDateString() }} · {{ $permission->windowLabel() }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="{{ route('admin.permissions.index') }}">{{ __('رجوع') }}</a>
      @if ($permission->isPending() && auth()->user()->can('attendance-permissions.approve'))
        <a class="btn btn-outline" href="{{ route('admin.permissions.reject.form', $permission) }}">{{ __('رفض') }}</a>
        <form method="POST" action="{{ route('admin.permissions.approve', $permission) }}" data-confirm="{{ __('اعتماد هذا الإذن؟') }}">
          @csrf
          <button class="btn btn-primary" type="submit">{{ __('اعتماد الإذن') }}</button>
        </form>
      @endif
      @can('attendance-permissions.delete')
        @include('admin.partials.delete-form', [
          'action' => route('admin.permissions.destroy', $permission),
          'confirm' => __('حذف هذا الإذن؟'),
        ])
      @endcan
    </div>
  </div>

  <div class="grid g3 mb-16">
    <div class="card"><div class="card-body">
      <div class="small muted">{{ __('الحالة') }}</div>
      <div class="mt-8"><span class="badge {{ $badge[$permission->status->value] ?? 'b-neutral' }}">{{ $permission->status->getLabel() }}</span></div>
      <div class="small muted mt-16">{{ __('المدة') }}</div>
      <div style="font-size:22px;font-weight:800">{{ $permission->minutes }} <small class="muted">{{ __('دقيقة') }}</small></div>
      <div class="small muted mt-16">{{ __('نوع الإذن') }}</div>
      <div>{{ $permission->type?->name_ar }} <span class="sub">({{ $permission->type?->categoryLabel() }})</span></div>
    </div></div>

    <div class="card"><div class="card-body">
      <div class="small muted">{{ __('الموظف') }}</div>
      <div><b>{{ $permission->employee?->full_name_ar }}</b></div>
      <div class="sub">{{ $permission->employee?->employee_number }} · {{ $permission->employee?->department?->name_ar }}</div>
      <div class="small muted mt-16">{{ __('موقع العمل') }}</div>
      <div>{{ $permission->employee?->workLocation?->name_ar ?? '—' }}</div>
      <div class="small muted mt-16">{{ __('سبب الإذن') }}</div>
      <div>{{ $permission->reason ?: '—' }}</div>
    </div></div>

    <div class="card"><div class="card-body">
      <div class="small muted">{{ __('القرار') }}</div>
      <div>{{ $permission->decidedBy?->name ?? '—' }}</div>
      <div class="sub">{{ $permission->decided_at?->format('Y-m-d H:i') ?? '—' }}</div>
      <div class="small muted mt-16">{{ __('ملاحظة القرار') }}</div>
      <div>{{ $permission->decision_note ?: '—' }}</div>
      <div class="small muted mt-16">{{ __('أُنشئ بواسطة') }}</div>
      <div>{{ $permission->createdBy?->name ?? '—' }}</div>
    </div></div>
  </div>

  <div class="card mb-16">
    <div class="card-head"><div><div class="card-title">{{ __('سجل الحضور المرتبط') }}</div><div class="card-sub">{{ __('تُطبَّق دقائق الإذن على التأخير والخروج المبكر تلقائياً عند الاعتماد.') }}</div></div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>{{ __('التاريخ') }}</th>
            <th>{{ __('الحضور') }}</th>
            <th>{{ __('الانصراف') }}</th>
            <th>{{ __('تأخير') }}</th>
            <th>{{ __('مبرَّر بإذن') }}</th>
            <th>{{ __('خروج مبكر') }}</th>
            <th>{{ __('دقائق الأذونات') }}</th>
            <th>{{ __('الحالة') }}</th>
          </tr>
        </thead>
        <tbody>
          @if ($permission->record)
            <tr>
              <td class="mono small">{{ $permission->record->work_date->toDateString() }}</td>
              <td class="mono small">{{ $permission->record->check_in_at?->format('H:i') ?? '—' }}</td>
              <td class="mono small">{{ $permission->record->check_out_at?->format('H:i') ?? '—' }}</td>
              <td class="num">{{ $permission->record->late_minutes }} {{ __('د') }}</td>
              <td class="num">{{ $permission->record->permission_justified_minutes }} {{ __('د') }}</td>
              <td class="num">{{ $permission->record->early_leave_minutes }} {{ __('د') }}</td>
              <td class="num">{{ $permission->record->permission_minutes }} {{ __('د') }}</td>
              <td>{{ $permission->record->status->getLabel() }}</td>
            </tr>
          @else
            <tr><td colspan="8" class="muted" style="text-align:center;padding:24px">{{ __('لا يوجد سجل حضور لهذا اليوم بعد. سيُطبَّق الإذن عند تسجيل البصمة.') }}</td></tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><div class="card-title">{{ __('أذونات أخرى في نفس اليوم') }}</div></div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('النوع') }}</th><th>{{ __('الفترة') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($sameDay as $other)
            <tr>
              <td>{{ $other->type?->name_ar }}</td>
              <td class="mono small">{{ $other->windowLabel() }}</td>
              <td><span class="badge {{ $badge[$other->status->value] ?? 'b-neutral' }}">{{ $other->status->getLabel() }}</span></td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.permissions.show', $other) }}">{{ __('عرض') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="4" class="muted" style="text-align:center;padding:20px">{{ __('لا توجد أذونات أخرى.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
