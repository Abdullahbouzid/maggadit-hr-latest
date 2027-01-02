@extends('admin.layout')

@section('title', __('إسناد الموظفين للدوام'))
@section('crumb', __('جداول وأنواع الدوام'))
@section('page', 'schedules')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('إسناد الموظفين لجداول الدوام') }}</h1>
      <p class="page-desc">{{ __('اختر الجدول والموظفين وتاريخ السريان — يُحفظ سجل الإسناد السابق تلقائياً.') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.schedules.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-arrow-right"></use></svg> {{ __('العودة للجداول') }}
      </a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div class="card-title">{{ __('إسناد جديد') }}</div>
      <div class="right"><span class="badge b-neutral no-dot">{{ $employees->count() }} {{ __('موظف') }}</span></div>
    </div>
    <div class="card-body">
      <form method="POST" action="{{ route('admin.schedules.assign.store') }}" data-confirm="{{ __('إسناد جدول الدوام للموظفين المحددين؟') }}">
        @csrf
        <div class="form-grid three">
          <div class="field">
            <label>{{ __('جدول الدوام') }}</label>
            <select class="select" name="work_schedule_id" required>
              <option value="">{{ __('اختر الجدول') }}</option>
              @foreach ($schedules as $schedule)
                <option value="{{ $schedule->id }}" @selected((int) old('work_schedule_id', request('schedule')) === $schedule->id)>
                  {{ $schedule->name }} — {{ $schedule->weeklySummary() }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label>{{ __('ساري من تاريخ') }}</label>
            <input class="input mono" type="date" name="effective_from" value="{{ old('effective_from', now()->toDateString()) }}" required>
          </div>
          <div class="field">
            <label>{{ __('سبب الإسناد (اختياري)') }}</label>
            <input class="input" name="reason" value="{{ old('reason') }}" placeholder="{{ __('نقل إلى الوردية المسائية') }}">
          </div>
        </div>

        <div class="row between mt-16" style="align-items:center">
          <div class="card-title" style="font-size:13px">{{ __('الموظفون') }}</div>
          <label class="small" style="display:flex;gap:6px;align-items:center">
            <input type="checkbox" id="select-all" style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('تحديد الكل') }}
          </label>
        </div>

        <div class="table-wrap mt-8">
          <table class="tbl">
            <thead>
              <tr><th style="width:38px"></th><th>{{ __('الرقم الوظيفي') }}</th><th>{{ __('الموظف') }}</th><th>{{ __('القسم') }}</th><th>{{ __('الجدول الحالي') }}</th><th>{{ __('الدوام الحالي') }}</th></tr>
            </thead>
            <tbody>
              @foreach ($employees as $employee)
                <tr>
                  <td><input type="checkbox" class="emp-check" name="employee_ids[]" value="{{ $employee->id }}" @checked(in_array($employee->id, old('employee_ids', []))) style="accent-color:var(--brand-500);width:16px;height:16px"></td>
                  <td class="mono small">{{ $employee->employee_number }}</td>
                  <td>
                    <b>{{ $employee->full_name_ar }}</b>
                    <div class="sub">{{ $employee->jobPosition?->title_ar ?? '—' }}</div>
                  </td>
                  <td class="small muted">{{ $employee->department?->name_ar ?? '—' }}</td>
                  <td class="small">{{ $employee->workSchedule?->name ?? __('بدون جدول') }}</td>
                  <td class="small mono">
                    {{ $employee->start_time ? substr((string) $employee->start_time, 0, 5) : '—' }}
                    <span class="muted">→</span>
                    {{ $employee->end_time ? substr((string) $employee->end_time, 0, 5) : '—' }}
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="row mt-16">
          <button class="btn btn-primary" type="submit">{{ __('إسناد الموظفين المحددين') }}</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div class="card-title">{{ __('سجل الإسنادات') }}</div>
      <div class="right"><span class="badge b-neutral no-dot">{{ __('آخر') }} {{ $history->count() }}</span></div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('الجدول') }}</th><th>{{ __('من') }}</th><th>{{ __('إلى') }}</th><th>{{ __('السبب') }}</th><th>{{ __('بواسطة') }}</th></tr></thead>
        <tbody>
          @forelse ($history as $row)
            <tr>
              <td>
                <b>{{ $row->employee?->full_name_ar ?? '—' }}</b>
                <div class="sub mono">{{ $row->employee?->employee_number }}</div>
              </td>
              <td class="small">{{ $row->schedule?->name ?? '—' }}</td>
              <td class="num small">{{ $row->effective_from?->format('Y-m-d') }}</td>
              <td class="num small">{{ $row->effective_to?->format('Y-m-d') ?? __('مفتوح') }}</td>
              <td class="small muted">{{ $row->reason ?: '—' }}</td>
              <td class="small muted">{{ $row->assignedBy?->name ?? __('النظام') }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="muted" style="text-align:center;padding:26px">{{ __('لا يوجد سجل إسنادات بعد.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <script>
    document.getElementById('select-all')?.addEventListener('change', function (event) {
      document.querySelectorAll('.emp-check').forEach(function (checkbox) {
        checkbox.checked = event.target.checked;
      });
    });
  </script>
@endsection
