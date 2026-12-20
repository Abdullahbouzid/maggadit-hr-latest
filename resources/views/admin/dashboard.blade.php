@extends('admin.layout')

@section('title', __('لوحة التحكم'))
@section('crumb', __('لوحة التحكم'))
@section('page', 'dashboard')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('صباح الخير،') }} {{ auth()->user()->name }}</h1>
      <p class="page-desc">{{ now()->translatedFormat(__('l، j F Y')) }} {{ __('· المقر الرئيسي وجميع الفروع') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.reports.export') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-download"></use></svg> {{ __('تصدير التقرير') }}
      </a>
      <a class="btn btn-primary" href="{{ route('admin.attendance.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('تسجيل حضور يدوي') }}
      </a>
    </div>
  </div>

  @if ($rejectedToday > 0)
    <div class="note mb-16">
      <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-shield-check"></use></svg>
      <div><b>{{ $rejectedToday }} {{ __('محاولات تسجيل خارج النطاق الجغرافي') }}</b> {{ __('اليوم —') }}
        <a href="{{ route('admin.attendance.review') }}" style="font-weight:700;text-decoration:underline">{{ __('فتح المراجعة') }}</a></div>
    </div>
  @endif

  <div class="grid g5 mb-16">
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon green"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-user-check"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('الحاضرون اليوم') }}</div>
          <div class="stat-value">{{ $stats['present'] }} <small>/ {{ $stats['total'] }}</small></div>
          <div class="stat-trend {{ $deltas['present'] >= 0 ? 'up' : 'down' }}">
            <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-trending-up"></use></svg>
            {{ $deltas['present'] >= 0 ? '+' : '' }}{{ $deltas['present'] }} {{ __('مقارنة بالأمس') }}
          </div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon amber"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-timer"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('المتأخرون') }}</div>
          <div class="stat-value">{{ $stats['late'] }}</div>
          <div class="stat-trend {{ $deltas['late'] <= 0 ? 'up' : 'down' }}">
            {{ $deltas['late'] >= 0 ? '+' : '' }}{{ $deltas['late'] }} {{ __('عن الأمس') }}
          </div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon red"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-x-circle"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('الغائبون') }}</div>
          <div class="stat-value">{{ $stats['absent'] }}</div>
          <div class="stat-trend" style="color:var(--ink-400)">{{ $attendanceRate }}{{ __('% نسبة الحضور') }}</div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon blue"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-calendar-check"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('في إجازة معتمدة') }}</div>
          <div class="stat-value">{{ $stats['on_leave'] }}</div>
          <div class="stat-trend" style="color:var(--ink-400)">
            {{ $stats['total'] > 0 ? round($stats['on_leave'] / $stats['total'] * 100, 1) : 0 }}{{ __('% من الموظفين') }}
          </div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-clock"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('ساعات العمل اليوم') }}</div>
          <div class="stat-value">{{ number_format($stats['worked_hours'], 1) }}<small>{{ __('س') }}</small></div>
          <div class="stat-trend {{ $deltas['worked'] >= 0 ? 'up' : 'down' }}">
            <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-trending-up"></use></svg>
            {{ $deltas['worked'] >= 0 ? '+' : '' }}{{ $deltas['worked'] }} {{ __('س عن الأمس') }}
          </div>
        </div>
      </div>
    </div>
  </div>

  @include('admin.partials.charts')

  <div class="split mb-16">
    <div class="card">
      <div class="card-head">
        <div>
          <div class="card-title">{{ __('حضور اليوم') }}</div>
          <div class="card-sub">{{ __('أحدث عمليات تسجيل الحضور والانصراف') }}</div>
        </div>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.attendance.index') }}">{{ __('عرض الكل') }}</a>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>{{ __('الموظف') }}</th>
              <th>{{ __('الموقع') }}</th>
              <th>{{ __('الحضور') }}</th>
              <th>{{ __('الانصراف') }}</th>
              <th>{{ __('الحالة') }}</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($records as $record)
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
                <td class="small">{{ $record->workLocation?->name_ar }}</td>
                <td class="num">{{ $record->check_in_at?->format('H:i') ?? '—' }}</td>
                <td class="num">{{ $record->check_out_at?->format('H:i') ?? '—' }}</td>
                <td>
                  <span class="badge {{ ['present' => 'b-success', 'late' => 'b-warning', 'absent' => 'b-danger', 'leave' => 'b-info'][$record->status->value] ?? 'b-neutral' }}">
                    {{ $record->status->getLabel() }}
                  </span>
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="muted" style="text-align:center;padding:26px">{{ __('لا توجد سجلات حضور اليوم بعد.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <div class="card-title">{{ __('طلبات إجازة بانتظار الاعتماد') }}</div>
          <div class="card-sub">{{ $pendingRequests->count() }} {{ __('طلبات تحتاج قراراً') }}</div>
        </div>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.leave-requests.index', ['status' => 'pending']) }}">{{ __('عرض الكل') }}</a>
      </div>
      <div class="card-body">
        @forelse ($pendingRequests as $leave)
          <div class="row between" style="padding:10px 0;border-bottom:1px solid var(--ink-100)">
            <div class="person">
              <span class="avatar amber">{{ mb_substr($leave->employee?->full_name_ar ?? __('م'), 0, 1) }}</span>
              <div>
                <div class="p-name">{{ $leave->employee?->full_name_ar }}</div>
                <div class="p-meta">{{ $leave->leaveType?->name_ar }} · {{ $leave->start_date?->format('d/m') }} — {{ $leave->end_date?->format('d/m') }}</div>
              </div>
            </div>
            <div class="row" style="gap:6px;align-items:center">
              <span class="badge b-warning">{{ rtrim(rtrim(number_format((float) $leave->days, 2, '.', ''), '0'), '.') }} {{ __('يوم') }}</span>
              <form method="POST" action="{{ route('admin.leave-requests.approve', $leave) }}">
                @csrf
                <button class="btn btn-success btn-icon" type="submit" title="{{ __('اعتماد') }}">
                  <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-check"></use></svg>
                </button>
              </form>
              <form method="POST" action="{{ route('admin.leave-requests.reject', $leave) }}">
                @csrf
                <button class="btn btn-outline btn-icon" type="submit" title="{{ __('رفض') }}" style="color:var(--danger-600)">
                  <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-x"></use></svg>
                </button>
              </form>
            </div>
          </div>
        @empty
          <div class="empty">{{ __('لا توجد طلبات معلّقة.') }}</div>
        @endforelse
      </div>
    </div>
  </div>

  <div class="grid g2">
    @include('admin.partials.locations-map-live', ['locations' => $locations, 'mapHeight' => 330, 'showManageLink' => true])

    <div class="card">
      <div class="card-head">
        <div class="card-title">{{ __('أرصدة الإجازات (ساعات)') }}</div>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.leave-balances.index') }}">{{ __('إدارة الأرصدة') }}</a>
      </div>
      <div class="card-body">
        @foreach ($balances as $balance)
          <div class="kpi-row">
            <span>{{ $balance['name'] }}</span>
            <span class="num"><b>{{ $balance['balance'] }}</b> <span class="muted small">{{ __('/ مستخدم') }} {{ $balance['used'] }}</span></span>
          </div>
        @endforeach
      </div>
      <div class="card-head" style="border-top:1px solid var(--line);border-bottom:0">
        <div class="card-title" style="font-size:13px">{{ __('العطلات القادمة') }}</div>
      </div>
      <div class="card-body tight">
        @forelse ($upcomingHolidays as $holiday)
          <div class="row between" style="padding:8px 0">
            <span>{{ $holiday->name_ar }}</span>
            <span class="num muted small">{{ $holiday->start_date?->format('d/m/Y') }}</span>
          </div>
        @empty
          <div class="empty">{{ __('لا توجد عطلات قادمة.') }}</div>
        @endforelse
      </div>
    </div>
  </div>
@endsection
