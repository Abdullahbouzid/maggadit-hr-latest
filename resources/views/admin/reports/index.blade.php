@extends('admin.layout')

@section('title', __('مركز التقارير'))
@section('crumb', __('مركز التقارير'))
@section('page', 'reports')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('مركز التقارير') }}</h1>
      <p class="page-desc">{{ $from }} — {{ $to }} · {{ $summary['records'] }} {{ __('سجل حضور') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.reports.export', request()->only('from', 'to', 'location', 'department')) }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-download"></use></svg> {{ __('تصدير CSV') }}
      </a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:16px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="width:160px"><label>{{ __('من تاريخ') }}</label><input class="input mono" type="date" name="from" value="{{ $from }}"></div>
        <div class="field" style="width:160px"><label>{{ __('إلى تاريخ') }}</label><input class="input mono" type="date" name="to" value="{{ $to }}"></div>
        <div class="field" style="width:180px">
          <label>{{ __('الموقع') }}</label>
          <select class="select" name="location">
            <option value="">{{ __('كل المواقع') }}</option>
            @foreach ($locations as $location)
              <option value="{{ $location->id }}" @selected(request('location') == $location->id)>{{ $location->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:180px">
          <label>{{ __('القسم') }}</label>
          <select class="select" name="department">
            <option value="">{{ __('كل الأقسام') }}</option>
            @foreach ($departments as $department)
              <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <button class="btn btn-primary" type="submit">{{ __('تحديث التقرير') }}</button>
      </form>
    </div>
  </div>

  <div class="grid g5 mb-16">
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('الموظفون') }}</div><div class="stat-value">{{ $summary['employees'] }}</div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('السجلات') }}</div><div class="stat-value">{{ $summary['records'] }}</div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('ساعات العمل') }}</div><div class="stat-value">{{ $summary['worked'] }}</div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('دقائق التأخير') }}</div><div class="stat-value">{{ $summary['late'] }}</div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('دقائق إضافي') }}</div><div class="stat-value">{{ $summary['overtime'] }}</div></div></div></div>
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
        <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('القسم') }}</th><th>{{ __('أيام مسجّلة') }}</th><th>{{ __('ساعات العمل') }}</th><th>{{ __('تأخير (د)') }}</th><th>{{ __('إضافي (د)') }}</th><th>{{ __('غياب') }}</th></tr></thead>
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
