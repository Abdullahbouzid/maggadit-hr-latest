@extends('admin.layout')

@section('title', __('مركز التقارير'))
@section('crumb', __('مركز التقارير'))
@section('page', 'reports')

@php
  $exportQuery = collect(request()->only([
    'from', 'to', 'employee', 'q', 'department', 'location', 'status', 'schedule', 'registration',
  ]))->merge([
    'late_only' => request()->boolean('late_only') ? 1 : null,
    'overtime_only' => request()->boolean('overtime_only') ? 1 : null,
    'missing_checkout' => request()->boolean('missing_checkout') ? 1 : null,
  ])->filter(fn ($v) => $v !== null && $v !== '')->all();
@endphp

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('مركز التقارير') }}</h1>
      <p class="page-desc">{{ $from }} — {{ $to }} · {{ $summary['records'] }} {{ __('سجل حضور') }} · {{ $summary['employees'] }} {{ __('موظف') }}</p>
    </div>
    <div class="page-actions">
      @can('reports.export')
        <a class="btn btn-outline" href="{{ route('admin.reports.export', $exportQuery + ['format' => 'xlsx']) }}">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-download"></use></svg> {{ __('Excel') }}
        </a>
        <a class="btn btn-outline" href="{{ route('admin.reports.export', $exportQuery + ['format' => 'pdf']) }}">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-file-text"></use></svg> {{ __('PDF') }}
        </a>
        <a class="btn btn-ghost" href="{{ route('admin.reports.export', $exportQuery + ['format' => 'csv']) }}">{{ __('CSV') }}</a>
      @endcan
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('فلاتر التقرير') }}</div>
        <div class="card-sub">{{ __('تُطبَّق الفلاتر نفسها على العرض وعلى ملفات Excel و PDF.') }}</div>
      </div>
    </div>
    <div class="card-body">
      <form method="GET" class="form-grid three" style="gap:12px">
        <div class="field"><label>{{ __('من تاريخ') }}</label><input class="input mono" type="date" name="from" value="{{ $from }}"></div>
        <div class="field"><label>{{ __('إلى تاريخ') }}</label><input class="input mono" type="date" name="to" value="{{ $to }}"></div>
        <div class="field">
          <label>{{ __('الموظف') }}</label>
          <select class="select" name="employee">
            <option value="">{{ __('كل الموظفين') }}</option>
            @foreach ($employees as $employee)
              <option value="{{ $employee->id }}" @selected((int) request('employee') === $employee->id)>{{ $employee->employee_number }} — {{ $employee->full_name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field"><label>{{ __('الرقم الوظيفي أو الاسم') }}</label><input class="input" name="q" value="{{ request('q') }}" placeholder="{{ __('بحث حر…') }}"></div>
        <div class="field">
          <label>{{ __('القسم') }}</label>
          <select class="select" name="department">
            <option value="">{{ __('كل الأقسام') }}</option>
            @foreach ($departments as $department)
              <option value="{{ $department->id }}" @selected((int) request('department') === $department->id)>{{ $department->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label>{{ __('موقع العمل') }}</label>
          <select class="select" name="location">
            <option value="">{{ __('كل المواقع') }}</option>
            @foreach ($locations as $location)
              <option value="{{ $location->id }}" @selected((int) request('location') === $location->id)>{{ $location->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label>{{ __('جدول الدوام') }}</label>
          <select class="select" name="schedule">
            <option value="">{{ __('كل الجداول') }}</option>
            @foreach ($schedules as $schedule)
              <option value="{{ $schedule->id }}" @selected((int) request('schedule') === $schedule->id)>{{ $schedule->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label>{{ __('حالة الحضور') }}</label>
          <select class="select" name="status">
            <option value="">{{ __('كل الحالات') }}</option>
            @foreach ($statuses as $status)
              <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->getLabel() }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label>{{ __('طريقة التسجيل') }}</label>
          <select class="select" name="registration">
            <option value="">{{ __('الكل') }}</option>
            <option value="auto" @selected(request('registration') === 'auto')>{{ __('تسجيل آلي (GPS)') }}</option>
            <option value="manual" @selected(request('registration') === 'manual')>{{ __('تسجيل يدوي') }}</option>
          </select>
        </div>
      </form>
      <form method="GET" class="row wrap mt-8" style="gap:16px;align-items:center">
        @foreach (request()->only(['from', 'to', 'employee', 'q', 'department', 'location', 'status', 'schedule', 'registration']) as $key => $value)
          @if ($value !== null && $value !== '')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
        @endforeach
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="late_only" value="1" @checked(request()->boolean('late_only')) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('المتأخرون فقط') }}</label>
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="overtime_only" value="1" @checked(request()->boolean('overtime_only')) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('العمل الإضافي فقط') }}</label>
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="missing_checkout" value="1" @checked(request()->boolean('missing_checkout')) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('لم يسجلوا انصرافاً') }}</label>
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="with_permissions" value="1" @checked(request()->boolean('with_permissions')) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('من لديهم أذونات') }}</label>
        <button class="btn btn-primary btn-sm" type="submit">{{ __('تطبيق الفلاتر') }}</button>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.reports.index') }}">{{ __('إعادة تعيين') }}</a>
      </form>
    </div>
  </div>

  <div class="grid g6 mb-16">
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('السجلات') }}</div><div class="stat-value">{{ $summary['records'] }}</div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('ساعات العمل') }}</div><div class="stat-value">{{ $summary['worked_hours'] }}</div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('دقائق التأخير') }}</div><div class="stat-value">{{ $summary['late_minutes'] }}</div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('دقائق إضافي') }}</div><div class="stat-value">{{ $summary['overtime_minutes'] }}</div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('بدون انصراف') }}</div><div class="stat-value">{{ $summary['missing_checkout'] }}</div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('دقائق الأذونات') }}</div><div class="stat-value">{{ $summary['permission_minutes'] }}</div></div></div></div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('تفصيل سجلات الحضور') }}</div>
        <div class="card-sub">{{ __('أول') }} {{ min($records->count(), 200) }} {{ __('سجل من أصل') }} {{ $records->count() }} {{ __('— التصدير يشمل كل النتائج') }}</div>
      </div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>{{ __('الموظف') }}</th>
            <th>{{ __('الموقع') }}</th>
            <th>{{ __('التاريخ') }}</th>
            <th>{{ __('الحضور') }}</th>
            <th>{{ __('الانصراف') }}</th>
            <th>{{ __('ساعات') }}</th>
            <th>{{ __('تأخير') }}</th>
            <th>{{ __('مبرَّر') }}</th>
            <th>{{ __('أذونات') }}</th>
            <th>{{ __('إضافي') }}</th>
            <th>{{ __('الحالة') }}</th>
            <th>{{ __('المبرر') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($records->take(200) as $record)
            <tr>
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($record->employee?->full_name_ar ?? __('م'), 0, 1) }}</span>
                  <div>
                    <div class="p-name">{{ $record->employee?->full_name_ar }}</div>
                    <div class="p-meta mono">{{ $record->employee?->employee_number }}</div>
                  </div>
                </div>
              </td>
              <td class="small">{{ $record->workLocation?->name_ar ?? '—' }}</td>
              <td class="num small">{{ $record->work_date?->format('Y-m-d') }}</td>
              <td class="num small">{{ $record->check_in_at?->format('H:i') ?? '—' }}</td>
              <td class="num small">{{ $record->check_out_at?->format('H:i') ?? '—' }}</td>
              <td class="num">{{ round(((int) $record->worked_minutes) / 60, 1) }}</td>
              <td class="num">{{ (int) $record->late_minutes }}</td>
              <td class="num">{{ (int) $record->justified_minutes }}</td>
              <td class="num">
                @if ($record->permissions->isNotEmpty())
                  <span title="{{ $record->permissions->map(fn ($p) => ($p->type?->name_ar ?? '').' '.$p->windowLabel())->implode(' · ') }}">{{ (int) $record->permission_minutes }}</span>
                @else
                  —
                @endif
              </td>
              <td class="num">{{ (int) $record->overtime_minutes }}</td>
              <td>
                <span class="badge {{ ['present' => 'b-success', 'late' => 'b-warning', 'absent' => 'b-danger', 'leave' => 'b-info', 'holiday' => 'b-neutral'][$record->status->value] ?? 'b-neutral' }}">
                  {{ $record->status->getLabel() }}
                </span>
              </td>
              <td class="small" style="max-width:220px">
                @php($reason = $record->justificationReason())
                @if ($reason !== '')
                  <span title="{{ $reason }}">{{ \Illuminate\Support\Str::limit($reason, 48) }}</span>
                @else
                  <span class="muted">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="12" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد بيانات مطابقة للفلاتر.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('ملخص الحضور حسب الموظف') }}</div>
        <div class="card-sub">{{ __('مرتب حسب ساعات العمل الفعلية') }}</div>
      </div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('القسم') }}</th><th>{{ __('أيام مسجّلة') }}</th><th>{{ __('ساعات العمل') }}</th><th>{{ __('تأخير (د)') }}</th><th>{{ __('أذونات (د)') }}</th><th>{{ __('إضافي (د)') }}</th><th>{{ __('غياب') }}</th></tr></thead>
        <tbody>
          @forelse ($byEmployee as $row)
            <tr>
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($row['employee']?->full_name_ar ?? __('م'), 0, 1) }}</span>
                  <div>
                    <div class="p-name">{{ $row['employee']?->full_name_ar }}</div>
                    <div class="p-meta mono">{{ $row['employee']?->employee_number }}</div>
                  </div>
                </div>
              </td>
              <td class="small">{{ $row['employee']?->department?->name_ar ?? '—' }}</td>
              <td class="num">{{ $row['days'] }}</td>
              <td class="num"><b>{{ $row['worked'] }}</b></td>
              <td class="num">{{ $row['late'] }}</td>
              <td class="num">{{ $row['overtime'] }}</td>
              <td class="num">{{ $row['absent'] }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد بيانات في هذه الفترة.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
