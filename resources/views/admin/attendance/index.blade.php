@extends('admin.layout')

@section('title', __('سجلات الحضور'))
@section('crumb', __('سجلات الحضور'))
@section('page', 'attendance')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('سجلات الحضور والانصراف') }}</h1>
      <p class="page-desc">{{ now()->translatedFormat(__('l، j F Y')) }} · {{ $records->total() }} {{ __('سجل') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.attendance.review') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-shield-check"></use></svg> {{ __('مراجعة المحاولات') }}
      </a>
      <form method="POST" action="{{ route('admin.attendance.mark-absences') }}" data-confirm="{{ __('تسجيل غياب لكل من لم يسجّل حضوراً اليوم؟') }}">
        @csrf
        <button class="btn btn-outline" type="submit">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-alert"></use></svg> {{ __('رصد غياب اليوم') }}
        </button>
      </form>
      <a class="btn btn-primary" href="{{ route('admin.attendance.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('تسجيل يدوي') }}
      </a>
    </div>
  </div>


  <div class="card mb-16">
    <div class="card-body" style="padding:16px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="width:160px"><label>{{ __('من تاريخ') }}</label><input class="input mono" type="date" name="from" value="{{ request('from') }}"></div>
        <div class="field" style="width:160px"><label>{{ __('إلى تاريخ') }}</label><input class="input mono" type="date" name="to" value="{{ request('to') }}"></div>
        <div class="field" style="width:180px">
          <label>{{ __('الموقع') }}</label>
          <select class="select" name="location">
            <option value="">{{ __('كل المواقع') }}</option>
            @foreach ($locations as $location)
              <option value="{{ $location->id }}" @selected(request('location') == $location->id)>{{ $location->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:170px">
          <label>{{ __('القسم') }}</label>
          <select class="select" name="department">
            <option value="">{{ __('كل الأقسام') }}</option>
            @foreach ($departments as $department)
              <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:160px">
          <label>{{ __('الحالة') }}</label>
          <select class="select" name="status">
            <option value="">{{ __('كل الحالات') }}</option>
            @foreach ($statuses as $status)
              <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->getLabel() }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="flex:1;min-width:190px">
          <label>{{ __('بحث') }}</label>
          <div class="input-group">
            <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-search"></use></svg>
            <input class="input" name="q" placeholder="{{ __('اسم الموظف أو الرقم الوظيفي…') }}" value="{{ request('q') }}">
          </div>
        </div>
        <button class="btn btn-primary" type="submit">{{ __('تطبيق الفلاتر') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.attendance.index') }}">{{ __('مسح') }}</a>
      </form>
    </div>
  </div>

  <div class="grid g3 mb-16">
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('ساعات العمل') }}</div><div class="stat-value">{{ $totals['worked'] }} <small>{{ __('س') }}</small></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('دقائق التأخير') }}</div><div class="stat-value">{{ $totals['late'] }}</div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label">{{ __('دقائق إضافي') }}</div><div class="stat-value">{{ $totals['overtime'] }}</div></div></div></div>
  </div>

  <div class="card">
    @can('attendance.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-attendance',
        'action' => route('admin.attendance.bulk-destroy'),
        'selectedLabel' => __('سجل حضور محدد'),
        'confirm' => __('حذف سجلات الحضور المحددة؟ لا يمكن التراجع.'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            @can('attendance.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-attendance'])@endcan
            <th>{{ __('الموظف') }}</th>
            <th>{{ __('الموقع') }}</th>
            <th>{{ __('التاريخ') }}</th>
            <th>{{ __('الحضور') }}</th>
            <th>{{ __('الانصراف') }}</th>
            <th>{{ __('ساعات العمل') }}</th>
            <th>{{ __('تأخير (د)') }}</th>
            <th>{{ __('مبرر (د)') }}</th>
            <th>{{ __('إضافي (د)') }}</th>
            <th>{{ __('الحالة') }}</th>
            <th>{{ __('التسجيل') }}</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($records as $record)
            <tr>
              @can('attendance.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-attendance', 'id' => $record->id, 'label' => $record->employee?->full_name_ar])@endcan
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($record->employee?->full_name_ar ?? __('م'), 0, 1) }}</span>
                  <div>
                    <div class="p-name">{{ $record->employee?->full_name_ar }}</div>
                    <div class="p-meta mono">{{ $record->employee?->employee_number }} · {{ $record->employee?->department?->name_ar }}</div>
                  </div>
                </div>
              </td>
              <td class="small">{{ $record->workLocation?->name_ar }}</td>
              <td class="num">{{ $record->work_date?->format('Y-m-d') }}</td>
              <td class="num">{{ $record->check_in_at?->format('H:i') ?? '—' }}</td>
              <td class="num">{{ $record->check_out_at?->format('H:i') ?? '—' }}</td>
              <td class="num">{{ number_format($record->worked_minutes / 60, 2) }}</td>
              <td class="num">
                {{ $record->late_minutes }}
                @if ((int) $record->raw_late_minutes > (int) $record->late_minutes)
                  <div class="sub">{{ (int) $record->raw_late_minutes }} {{ __('قبل التبرير') }}</div>
                @endif
              </td>
              <td class="num">{{ $record->justified_minutes }}</td>
              <td class="num">{{ $record->overtime_minutes }}</td>
              <td>
                <span class="badge {{ ['present' => 'b-success', 'late' => 'b-warning', 'absent' => 'b-danger', 'leave' => 'b-info', 'holiday' => 'b-neutral'][$record->status->value] ?? 'b-neutral' }}">
                  {{ $record->status->getLabel() }}
                </span>
              </td>
              <td class="small">{{ $record->is_manual ? __('يدوي') : __('آلي') }}</td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.attendance.show', $record) }}">{{ __('عرض') }}</a>
                @if ((int) ($record->raw_late_minutes ?? $record->late_minutes) > 0)
                  @canany(['attendance.update', 'attendance.approve'])
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.attendance.justify.form', $record) }}">{{ __('تبرير') }}</a>
                  @endcanany
                @endif
                @can('attendance.delete')
                  @include('admin.partials.delete-form', [
                    'action' => route('admin.attendance.destroy', $record),
                    'confirm' => __('حذف سجل حضور').' '.$record->employee?->full_name_ar.' — '.$record->work_date?->format('Y-m-d').'؟',
                  ])
                @endcan
              </div></td>
            </tr>
          @empty
            <tr><td colspan="13" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد سجلات مطابقة للفلاتر.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $records])
  </div>
@endsection
