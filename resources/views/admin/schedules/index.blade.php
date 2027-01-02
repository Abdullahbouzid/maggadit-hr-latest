@extends('admin.layout')

@section('title', __('جداول وأنواع الدوام'))
@section('crumb', __('جداول وأنواع الدوام'))
@section('page', 'schedules')

@push('head')
<style>
  .day-grid th { font-size: 11px; white-space: nowrap; }
  .day-grid td { padding: 6px 8px; vertical-align: middle; }
  .day-grid .input { padding: 6px 8px; font-size: 12px; min-width: 92px; }
  .day-grid tr.is-off td { background: #fafafd; }
  .day-grid tr.is-off .input { opacity: .5; }
  .day-name { font-weight: 700; font-size: 12.5px; white-space: nowrap; }
  .window-legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 11.5px; color: var(--ink-400); margin-top: 8px; }
</style>
@endpush



@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('جداول وأنواع الدوام') }}</h1>
      <p class="page-desc">{{ __('اضبط أيام العمل وأوقات البصمة لكل جدول، وأسند الموظفين — مع دعم الورديات الصباحية والمسائية والجداول المتغيّرة يومياً.') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.schedules.assign') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-fingerprint"></use></svg> {{ __('إسناد الموظفين') }}
      </a>
      <a class="btn btn-primary" href="{{ route('admin.schedules.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('جدول دوام جديد') }}
      </a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-clock"></use></svg></div>
        <div><div class="stat-label">{{ __('جداول الدوام') }}</div><div class="stat-value" style="font-size:22px">{{ $schedules->count() }}</div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon green"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-users"></use></svg></div>
        <div><div class="stat-label">{{ __('موظفون مسندون') }}</div><div class="stat-value" style="font-size:22px">{{ $totalEmployees - $unassignedEmployees }} <small>/ {{ $totalEmployees }}</small></div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon amber"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-briefcase"></use></svg></div>
        <div><div class="stat-label">{{ __('أنواع الدوام') }}</div><div class="stat-value" style="font-size:22px">{{ $shifts->count() }}</div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon blue"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-badge-check"></use></svg></div>
        <div><div class="stat-label">{{ __('الجدول الافتراضي') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $schedules->firstWhere('is_default', true)?->name ?? '—' }}</div></div>
      </div>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div class="card-title">{{ __('جداول الدوام') }}</div>
      <div class="right"><span class="badge b-neutral no-dot">{{ $schedules->count() }} {{ __('جدول') }}</span></div>
    </div>
    @can('work-schedules.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-schedules',
        'action' => route('admin.schedules.bulk-destroy'),
        'selectedLabel' => __('جدول محدد'),
        'confirm' => __('حذف جداول الدوام المحددة؟ سيتم تخطي الجداول المرتبطة بموظفين.'),
      ])
    @endcan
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
        <thead>
          <tr>@can('work-schedules.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-schedules'])@endcan<th>{{ __('الجدول') }}</th><th>{{ __('النوع') }}</th><th>{{ __('الأيام والأوقات') }}</th><th>{{ __('ساعات/يوم') }}</th><th>{{ __('السماح') }}</th><th>{{ __('وقت البصمة') }}</th><th>{{ __('الموظفون') }}</th><th>{{ __('الحالة') }}</th><th></th></tr>
        </thead>
        <tbody>
          @forelse ($schedules as $schedule)
            <tr>
              @can('work-schedules.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-schedules', 'id' => $schedule->id, 'label' => $schedule->name])@endcan
              <td>
                <b><a href="{{ route('admin.schedules.show', $schedule) }}">{{ $schedule->name }}</a></b>
                <div class="sub mono">{{ $schedule->code ?: '—' }}@if ($schedule->name_en) · {{ $schedule->name_en }}@endif</div>
              </td>
              <td>
                <span class="badge {{ ['fixed' => 'b-info', 'shift' => 'b-warning', 'flexible' => 'b-success'][$schedule->type->value] ?? 'b-neutral' }}">
                  {{ $schedule->type->getLabel() }}
                </span>
              </td>
              <td class="small">{{ $schedule->weeklySummary() }}</td>
              <td class="num">{{ rtrim(rtrim(number_format((float) $schedule->daily_hours, 1), '0'), '.') }}</td>
              <td class="num">{{ $schedule->grace_minutes }} {{ __('د') }}</td>
              <td class="small mono">
                {{ $schedule->punch_in_from ? substr((string) $schedule->punch_in_from, 0, 5) : '—' }}
                <span class="muted">→</span>
                {{ $schedule->punch_in_to ? substr((string) $schedule->punch_in_to, 0, 5) : '—' }}
              </td>
              <td class="num">{{ $schedule->employees_count }}</td>
              <td>
                <span class="badge {{ $schedule->is_active ? 'b-success' : 'b-neutral' }}">{{ $schedule->is_active ? __('نشط') : __('موقوف') }}</span>
                @if ($schedule->is_default)<span class="badge b-info">{{ __('افتراضي') }}</span>@endif
              </td>
              <td class="row" style="gap:4px">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.schedules.show', $schedule) }}">{{ __('عرض') }}</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.schedules.edit', $schedule) }}">{{ __('تعديل') }}</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.schedules.assign', ['schedule' => $schedule->id]) }}">{{ __('إسناد') }}</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="10" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد جداول دوام بعد. أضف أول جدول دوام.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('أنواع الدوام / الورديات') }}</div>
        <div class="card-sub">{{ __('أنواع جاهزة تُستخدم للإسناد السريع ولعرض الورديات الصباحية والمسائية') }}</div>
      </div>
      <div class="right">
        <span class="badge b-neutral no-dot">{{ $shifts->count() }} {{ __('نوع') }}</span>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.shifts.create') }}">{{ __('نوع جديد') }}</a>
      </div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr>@can('work-shifts.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-shifts'])@endcan<th>{{ __('النوع') }}</th><th>{{ __('الجدول التابع') }}</th><th>{{ __('من') }}</th><th>{{ __('إلى') }}</th><th>{{ __('ليلية') }}</th><th>{{ __('موظفون') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($shifts as $shift)
            <tr>
              @can('work-shifts.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-shifts', 'id' => $shift->id, 'label' => $shift->name])@endcan
              <td><b>{{ $shift->name }}</b></td>
              <td class="small muted">{{ $shift->schedule?->name ?? '—' }}</td>
              <td class="num mono">{{ substr((string) $shift->start_time, 0, 5) }}</td>
              <td class="num mono">{{ substr((string) $shift->end_time, 0, 5) }}</td>
              <td class="small">{{ $shift->crosses_midnight ? __('نعم') : __('لا') }}</td>
              <td class="num">{{ $shift->assignments_count }}</td>
              <td><span class="badge {{ $shift->is_active ? 'b-success' : 'b-neutral' }}">{{ $shift->is_active ? __('نشط') : __('موقوف') }}</span></td>
              <td>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.shifts.edit', $shift) }}">{{ __('تعديل') }}</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="muted" style="text-align:center;padding:26px">{{ __('لا توجد أنواع دوام مسجّلة.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

@endsection
