@extends('admin.layout')

@section('title', __('ملف الموظف'))
@section('crumb', __('الموظفون / عرض'))
@section('page', 'employees')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $employee->full_name_ar }}</h1>
      <p class="page-desc mono">{{ $employee->employee_number }} · {{ $employee->jobPosition?->title_ar ?? __('بدون مسمى') }} · {{ $employee->department?->name_ar ?? __('بدون قسم') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.attendance.index', ['q' => $employee->employee_number]) }}">{{ __('سجلات الحضور') }}</a>
      <a class="btn btn-outline" href="{{ route('admin.leave-balances.show', $employee) }}">{{ __('رصيد الإجازات') }}</a>
      <a class="btn btn-primary" href="{{ route('admin.employees.edit', $employee) }}">{{ __('تعديل البيانات') }}</a>
      @can('employees.delete')
        @include('admin.partials.delete-form', [
          'action' => route('admin.employees.destroy', $employee),
          'confirm' => __('حذف الموظف').' '.$employee->full_name_ar.'؟',
          'buttonClass' => 'btn btn-outline is-danger',
        ])
      @endcan
      <a class="btn btn-ghost" href="{{ route('admin.employees.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="split-even">
    <div class="card">
      <div class="card-head"><div class="card-title">{{ __('البيانات الوظيفية') }}</div>
        <span class="badge {{ ['active' => 'b-success', 'suspended' => 'b-warning', 'resigned' => 'b-neutral', 'terminated' => 'b-danger'][$employee->status->value] ?? 'b-neutral' }}">{{ $employee->status->getLabel() }}</span>
      </div>
      <div class="card-body">
        <div class="form-grid two">
          <div><div class="stat-label">{{ __('موقع العمل') }}</div><div>{{ $employee->workLocation?->name_ar ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('جدول الدوام') }}</div><div>{{ $employee->workSchedule?->name ?? __('الافتراضي') }}</div></div>
          <div><div class="stat-label">{{ __('المدير المباشر') }}</div><div>{{ $employee->manager?->full_name_ar ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('نوع الدوام') }}</div><div>{{ $employee->employment_type?->getLabel() ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('ساعات العمل اليومية') }}</div><div class="mono">{{ $employee->daily_hours }}</div></div>
          <div><div class="stat-label">{{ __('أوقات الدوام') }}</div><div class="mono">{{ substr((string) $employee->start_time, 0, 5) }} — {{ substr((string) $employee->end_time, 0, 5) }}</div></div>
          <div><div class="stat-label">{{ __('فترة السماح') }}</div><div class="mono">{{ $employee->grace_minutes }} {{ __('دقيقة') }}</div></div>
          <div><div class="stat-label">{{ __('تاريخ التوظيف') }}</div><div class="mono">{{ $employee->hire_date?->format('Y-m-d') ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('الهاتف') }}</div><div class="mono">{{ $employee->phone ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('البريد الإلكتروني') }}</div><div class="mono">{{ $employee->email ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('حساب الدخول') }}</div>
            <div>
              @if ($employee->user)
                <span class="badge {{ $employee->user->is_active ? 'b-success' : 'b-warning' }}">{{ $employee->user->is_active ? __('مفعّل') : __('موقوف') }}</span>
                <span class="mono small">{{ $employee->user->email }}</span>
              @else
                <span class="badge b-neutral">{{ __('لا يوجد حساب') }}</span>
              @endif
            </div>
          </div>
          <div><div class="stat-label">{{ __('آخر دخول للتطبيق') }}</div><div class="mono">{{ $employee->user?->last_login_at?->format('Y-m-d H:i') ?? '—' }}</div></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">{{ __('أرصدة الإجازات') }}</div>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.leave-balances.show', $employee) }}">{{ __('كل الحركات') }}</a>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>{{ __('النوع') }}</th><th>{{ __('السنة') }}</th><th>{{ __('الرصيد (يوم)') }}</th><th>{{ __('المستخدم (يوم)') }}</th></tr></thead>
          <tbody>
            @forelse ($balances as $balance)
              <tr>
                <td class="small">{{ $balance->leaveType?->name_ar }}</td>
                <td class="num">{{ $balance->year }}</td>
                <td class="num"><b>{{ number_format($balance->balance_minutes / 60 / max(1, (float) $employee->daily_hours), 2) }}</b></td>
                <td class="num">{{ number_format($balance->used_minutes / 60 / max(1, (float) $employee->daily_hours), 2) }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد أرصدة مسجّلة.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card mt-16">
    <div class="card-head"><div class="card-title">{{ __('آخر 10 سجلات حضور') }}</div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('التاريخ') }}</th><th>{{ __('الموقع') }}</th><th>{{ __('الحضور') }}</th><th>{{ __('الانصراف') }}</th><th>{{ __('ساعات العمل') }}</th><th>{{ __('تأخير (د)') }}</th><th>{{ __('مبرر (د)') }}</th><th>{{ __('إضافي (د)') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($records as $record)
            <tr>
              <td class="num">{{ $record->work_date?->format('Y-m-d') }}</td>
              <td class="small">{{ $record->workLocation?->name_ar ?? '—' }}</td>
              <td class="num">{{ $record->check_in_at?->format('H:i') ?? '—' }}</td>
              <td class="num">{{ $record->check_out_at?->format('H:i') ?? '—' }}</td>
              <td class="num">{{ number_format($record->worked_minutes / 60, 2) }}</td>
              <td class="num">{{ $record->late_minutes }}</td>
              <td class="num">{{ $record->justified_minutes }}</td>
              <td class="num">{{ $record->overtime_minutes }}</td>
              <td class="small">{{ $record->status->getLabel() }}</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.attendance.show', $record) }}">{{ __('عرض') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="10" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد سجلات حضور.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card mt-16">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('مواقع تسجيل الحضور والانصراف') }}</div>
        <div class="card-sub">{{ __('يمكن للموظف البصم من أي موقع مسند له ما دام داخل نطاقه الجغرافي، ويتحقق الخادم من المسافة في كل عملية.') }}</div>
      </div>
      <div class="right">
        @can('employees.transfer')
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.transfers.locations', ['employee' => $employee->id]) }}">{{ __('إدارة المواقع') }}</a>
        @endcan
      </div>
    </div>
    <div class="card-body">
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
        <span class="badge b-success no-dot">{{ $checkInLocations->count() }} {{ __('موقع فعّال الآن') }}</span>
        <span class="badge b-neutral no-dot">{{ $assignedLocations->count() }} {{ __('إسناد مسجّل') }}</span>
      </div>

      @if ($assignedLocations->isEmpty())
        <div class="muted small">
          {{ __('لا توجد مواقع مسندة — يُستخدم الموقع الأساسي فقط:') }}
          <b>{{ $employee->workLocation?->name_ar ?? __('غير محدد') }}</b>
        </div>
      @else
        <div class="table-wrap">
          <table class="tbl">
            <thead>
              <tr>
                <th>{{ __('الموقع') }}</th>
                <th>{{ __('المدينة') }}</th>
                <th>{{ __('الإحداثيات') }}</th>
                <th>{{ __('نطاق السماح') }}</th>
                <th>{{ __('الصلاحية') }}</th>
                <th>{{ __('الحالة') }}</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($assignedLocations as $row)
                @php($location = $row['location'])
                @php($effective = $checkInLocations->contains('id', $location->id))
                <tr>
                  <td>
                    <b>{{ $location->name_ar }}</b>
                    <div class="sub mono">{{ $location->code }}</div>
                  </td>
                  <td class="small">{{ $location->city ?? '—' }}</td>
                  <td class="small mono">{{ number_format((float) $location->latitude, 5) }}, {{ number_format((float) $location->longitude, 5) }}</td>
                  <td class="num">{{ $location->geofence_radius_m }} {{ __('م') }}</td>
                  <td class="small mono">
                    {{ $row['valid_from'] ?? '—' }} → {{ $row['valid_to'] ?? __('مفتوح') }}
                  </td>
                  <td>
                    @if ($row['is_primary'])
                      <span class="badge b-success">{{ __('أساسي · فعّال') }}</span>
                    @elseif ($effective)
                      <span class="badge b-info">{{ __('فعّال') }}</span>
                    @else
                      <span class="badge b-warning">{{ __('غير فعّال حالياً') }}</span>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif

    </div>
  </div>

  <div class="card mt-16">
    <div class="card-head"><div class="card-title">{{ __('سجل التنقلات بين المواقع') }}</div>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.transfers.create', ['employee' => $employee->id]) }}">{{ __('تسجيل نقل') }}</a>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('من موقع') }}</th><th>{{ __('إلى موقع') }}</th><th>{{ __('التاريخ') }}</th><th>{{ __('السبب') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($transfers as $transfer)
            <tr>
              <td class="small">{{ $transfer->fromLocation?->name_ar ?? '—' }}</td>
              <td class="small"><b>{{ $transfer->toLocation?->name_ar ?? '—' }}</b></td>
              <td class="num">{{ $transfer->transferred_at?->format('Y-m-d') }}</td>
              <td class="small">{{ $transfer->reason ?? '—' }}</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.transfers.show', $transfer) }}">{{ __('عرض') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد تنقلات.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
