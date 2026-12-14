@extends('admin.layout')
@section('title', __('سجل حضور'))
@section('crumb', __('سجلات الحضور / عرض'))
@section('page', 'attendance')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $record->employee?->full_name_ar }}</h1>
      <p class="page-desc mono">{{ $record->employee?->employee_number }} · {{ $record->work_date?->format('Y-m-d') }} · {{ $record->status->getLabel() }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.employees.show', $record->employee) }}">{{ __('ملف الموظف') }}</a>
      @if ((int) ($record->raw_late_minutes ?? $record->late_minutes) > 0)
        <a class="btn btn-primary" href="{{ route('admin.attendance.justify.form', $record) }}">{{ __('تبرير التأخير') }}</a>
      @endif
      @can('attendance.delete')
        @include('admin.partials.delete-form', [
          'action' => route('admin.attendance.destroy', $record),
          'confirm' => __('حذف سجل الحضور').' — '.$record->work_date?->format('Y-m-d').'؟',
          'buttonClass' => 'btn btn-outline is-danger',
        ])
      @endcan
      <a class="btn btn-ghost" href="{{ route('admin.attendance.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الحضور') }}</div><div class="stat-value mono" style="font-size:20px">{{ $record->check_in_at?->format('H:i') ?? '—' }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الانصراف') }}</div><div class="stat-value mono" style="font-size:20px">{{ $record->check_out_at?->format('H:i') ?? '—' }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('ساعات العمل') }}</div><div class="stat-value" style="font-size:22px">{{ number_format($record->worked_minutes / 60, 2) }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الحالة') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $record->status->getLabel() }}</div></div></div></div>
  </div>

  <div class="split-even">
    <div class="card">
      <div class="card-head"><div class="card-title">{{ __('تفاصيل التسجيل') }}</div></div>
      <div class="card-body">
        <div class="form-grid two">
          <div><div class="stat-label">{{ __('الموقع') }}</div><div>{{ $record->workLocation?->name_ar ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('نوع التسجيل') }}</div><div>{{ $record->is_manual ? __('يدوي (إدارة)') : __('آلي (GPS)') }}</div></div>
          <div><div class="stat-label">{{ __('تأخير مسجّل') }}</div><div class="mono">{{ (int) ($record->raw_late_minutes ?? $record->late_minutes) }} {{ __('دقيقة') }}</div></div>
          <div><div class="stat-label">{{ __('تأخير مبرَّر') }}</div><div class="mono">{{ (int) $record->justified_minutes }} {{ __('دقيقة') }}</div></div>
          <div><div class="stat-label">{{ __('تأخير محتسب') }}</div><div class="mono">{{ (int) $record->late_minutes }} {{ __('دقيقة') }}</div></div>
          <div><div class="stat-label">{{ __('انصراف مبكر') }}</div><div class="mono">{{ (int) $record->early_leave_minutes }} {{ __('دقيقة') }}</div></div>
          <div><div class="stat-label">{{ __('عمل إضافي') }}</div><div class="mono">{{ (int) $record->overtime_minutes }} {{ __('دقيقة') }}</div></div>
          <div><div class="stat-label">{{ __('الجدول المجدول') }}</div><div class="mono">{{ $record->scheduled_start_at?->format('H:i') ?? '—' }} — {{ $record->scheduled_end_at?->format('H:i') ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('مسافة الحضور') }}</div><div class="mono">{{ $record->check_in_distance_m !== null ? $record->check_in_distance_m.__(' م') : '—' }}</div></div>
          <div><div class="stat-label">{{ __('مسافة الانصراف') }}</div><div class="mono">{{ $record->check_out_distance_m !== null ? $record->check_out_distance_m.__(' م') : '—' }}</div></div>
          <div><div class="stat-label">{{ __('دقة GPS') }}</div><div class="mono">{{ $record->check_in_accuracy_m !== null ? $record->check_in_accuracy_m.__(' م') : '—' }}</div></div>
          <div><div class="stat-label">{{ __('الجهاز') }}</div><div class="mono small">{{ $record->check_in_device ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('ملاحظات الإدارة') }}</div><div>{{ $record->notes ?? '—' }}</div></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">{{ __('تعديلات وتبريرات') }}</div></div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>{{ __('قبل') }}</th><th>{{ __('بعد') }}</th><th>{{ __('السبب') }}</th><th>{{ __('بواسطة') }}</th><th>{{ __('التاريخ') }}</th></tr></thead>
          <tbody>
            @forelse ($adjustments as $adjustment)
              <tr>
                <td class="small mono">{{ $adjustment->before ? json_encode($adjustment->before, JSON_UNESCAPED_UNICODE) : '—' }}</td>
                <td class="small mono">{{ $adjustment->after ? json_encode($adjustment->after, JSON_UNESCAPED_UNICODE) : '—' }}</td>
                <td class="small">{{ $adjustment->reason ?? '—' }}</td>
                <td class="small">{{ $adjustment->adjustedBy?->name ?? '—' }}</td>
                <td class="num small">{{ $adjustment->created_at?->format('Y-m-d H:i') }}</td>
              </tr>
            @empty
              <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد تعديلات.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card mt-16">
    <div class="card-head"><div class="card-title">{{ __('أحداث البصمة') }}</div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('الحدث') }}</th><th>{{ __('النتيجة') }}</th><th>{{ __('السبب') }}</th><th>{{ __('المسافة') }}</th><th>{{ __('الوقت') }}</th></tr></thead>
        <tbody>
          @forelse ($events as $event)
            <tr>
              <td class="small">{{ $event->type }}</td>
              <td class="small">{{ $event->result }}</td>
              <td class="small">{{ $event->rejection_reason ?? '—' }}</td>
              <td class="num small">{{ $event->distance_m !== null ? $event->distance_m.__(' م') : '—' }}</td>
              <td class="num small">{{ $event->created_at?->format('Y-m-d H:i:s') }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد أحداث.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
