@extends('admin.layout')

@section('title', __('جدول دوام'))
@section('crumb', __('جداول الدوام / عرض'))
@section('page', 'schedules')

@push('head')
<style>
  .day-grid th { font-size: 11px; white-space: nowrap; }
  .day-grid td { padding: 8px; vertical-align: middle; }
  .day-name { font-weight: 700; font-size: 12.5px; white-space: nowrap; }
</style>
@endpush

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $schedule->name }}</h1>
      <p class="page-desc mono">{{ $schedule->code ?: '—' }} · {{ $schedule->name_en ?: __('بدون اسم إنجليزي') }} · {{ $schedule->type->getLabel() }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.schedules.assign', ['schedule' => $schedule->id]) }}">{{ __('إسناد موظفين') }}</a>
      <a class="btn btn-primary" href="{{ route('admin.schedules.edit', $schedule) }}">{{ __('تعديل الجدول') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.schedules.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الأيام والأوقات') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $schedule->weeklySummary() }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('ساعات العمل اليومية') }}</div><div class="stat-value" style="font-size:22px">{{ rtrim(rtrim(number_format((float) $schedule->daily_hours, 1), '0'), '.') }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الموظفون المسندون') }}</div><div class="stat-value" style="font-size:22px">{{ $employees->count() }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الحالة') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $schedule->is_active ? __('نشط') : __('موقوف') }}@if ($schedule->is_default) · افتراضي @endif</div></div></div></div>
  </div>

  <div class="card mb-16">
    <div class="card-head"><div class="card-title">{{ __('قواعد الأيام') }}</div>
      <div class="right"><span class="badge b-neutral no-dot">{{ $schedule->days->where('is_working_day', true)->count() }} {{ __('أيام عمل') }}</span></div>
    </div>
    <div class="table-wrap">
      <table class="tbl day-grid">
        <thead><tr><th>{{ __('اليوم') }}</th><th>{{ __('دوام') }}</th><th>{{ __('من') }}</th><th>{{ __('إلى') }}</th><th>{{ __('سماح') }}</th><th>{{ __('استراحة') }}</th><th>{{ __('بصمة حضور') }}</th><th>{{ __('بصمة انصراف') }}</th></tr></thead>
        <tbody>
          @foreach ([__('الأحد'), __('الإثنين'), __('الثلاثاء'), __('الأربعاء'), __('الخميس'), __('الجمعة'), __('السبت')] as $weekday => $label)
            @php($day = $schedule->days->firstWhere('weekday', $weekday))
            <tr>
              <td class="day-name">{{ $label }}</td>
              <td>
                @if ($day?->is_working_day)
                  <span class="badge b-success">{{ __('دوام') }}</span>
                @else
                  <span class="badge b-neutral">{{ __('راحة') }}</span>
                @endif
              </td>
              <td class="num mono">{{ $day?->start_time ? substr((string) $day->start_time, 0, 5) : '—' }}</td>
              <td class="num mono">{{ $day?->end_time ? substr((string) $day->end_time, 0, 5) : '—' }}</td>
              <td class="num">{{ $day?->grace_minutes !== null ? $day->grace_minutes.__(' د') : '—' }}</td>
              <td class="num">{{ $day?->break_minutes !== null ? $day->break_minutes.__(' د') : '—' }}</td>
              <td class="small mono">{{ $day?->punch_in_from ? substr((string) $day->punch_in_from, 0, 5).' → '.substr((string) $day->punch_in_to, 0, 5) : __('افتراضي') }}</td>
              <td class="small mono">{{ $day?->punch_out_from ? substr((string) $day->punch_out_from, 0, 5).' → '.substr((string) $day->punch_out_to, 0, 5) : __('افتراضي') }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="split-even mb-16">
    <div class="card">
      <div class="card-head"><div class="card-title">{{ __('أنواع الدوام داخل الجدول') }}</div>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.shifts.create', ['schedule' => $schedule->id]) }}">{{ __('نوع جديد') }}</a>
      </div>
      @can('work-shifts.delete')
        @include('admin.partials.bulk-delete', [
          'formId' => 'bulk-shifts',
          'action' => route('admin.shifts.bulk-destroy'),
          'selectedLabel' => __('نوع دوام محدد'),
          'confirm' => __('حذف أنواع الدوام المحددة؟ سيتم تخطي الأنواع المسندة لموظفين.'),
        ])
      @endcan
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr>@can('work-shifts.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-shifts'])@endcan<th>{{ __('النوع') }}</th><th>{{ __('من') }}</th><th>{{ __('إلى') }}</th><th>{{ __('ليلي') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
          <tbody>
            @forelse ($schedule->shifts as $shift)
              <tr>
                @can('work-shifts.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-shifts', 'id' => $shift->id, 'label' => $shift->name])@endcan
                <td><b>{{ $shift->name }}</b></td>
                <td class="num mono">{{ substr((string) $shift->start_time, 0, 5) }}</td>
                <td class="num mono">{{ substr((string) $shift->end_time, 0, 5) }}</td>
                <td class="small">{{ $shift->crosses_midnight ? __('نعم') : __('لا') }}</td>
                <td><span class="badge {{ $shift->is_active ? 'b-success' : 'b-neutral' }}">{{ $shift->is_active ? __('نشط') : __('موقوف') }}</span></td>
                <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.shifts.edit', $shift) }}">{{ __('تعديل') }}</a></td>
              </tr>
            @empty
              <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد أنواع دوام لهذا الجدول.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">{{ __('آخر الإسنادات') }}</div>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.schedules.assign', ['schedule' => $schedule->id]) }}">{{ __('إسناد') }}</a>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('من تاريخ') }}</th><th>{{ __('إلى تاريخ') }}</th><th>{{ __('بواسطة') }}</th></tr></thead>
          <tbody>
            @forelse ($assignments as $assignment)
              <tr>
                <td class="small">{{ $assignment->employee?->full_name_ar }}</td>
                <td class="num small">{{ $assignment->effective_from?->format('Y-m-d') }}</td>
                <td class="num small">{{ $assignment->effective_to?->format('Y-m-d') ?? __('مفتوح') }}</td>
                <td class="small">{{ $assignment->assignedBy?->name ?? '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد إسنادات مؤرخة.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">{{ __('الموظفون على هذا الجدول') }}</div>
      <div class="right"><span class="badge b-neutral no-dot">{{ $employees->count() }} {{ __('موظف') }}</span></div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('القسم') }}</th><th>{{ __('الموقع') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($employees as $employee)
            <tr>
              <td><div class="person"><span class="avatar">{{ mb_substr($employee->full_name_ar, 0, 1) }}</span><div><div class="p-name">{{ $employee->full_name_ar }}</div><div class="p-meta mono">{{ $employee->employee_number }}</div></div></div></td>
              <td class="small">{{ $employee->department?->name_ar ?? '—' }}</td>
              <td class="small">{{ $employee->workLocation?->name_ar ?? '—' }}</td>
              <td class="small">{{ $employee->status->getLabel() }}</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.employees.show', $employee) }}">{{ __('عرض') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">{{ __('لا يوجد موظفون مسندون لهذا الجدول.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
