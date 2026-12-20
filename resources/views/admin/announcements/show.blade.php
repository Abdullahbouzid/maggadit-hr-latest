@extends('admin.layout')

@section('title', $announcement->title)
@section('crumb', __('الإعلانات / عرض'))
@section('page', 'announcements')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $announcement->title }}</h1>
      <p class="page-desc">
        {{ $announcement->start_date->format('Y-m-d') }} → {{ $announcement->end_date->format('Y-m-d') }}
        · {{ $announcement->daysCount() }} {{ __('يوم') }}
        · {{ $announcement->targetLabel() }}
      </p>
    </div>
    <div class="page-actions">
      @can('announcements.update')
        <a class="btn btn-outline" href="{{ route('admin.announcements.edit', $announcement) }}">{{ __('تعديل') }}</a>
        @if ($announcement->applied_at)
          <form class="inline-form" method="POST" action="{{ route('admin.announcements.revert', $announcement) }}" data-confirm="{{ __('إلغاء التطبيق وحذف سجلات الحضور المولّدة؟ لا تُعكس حركات الأرصدة.') }}">
            @csrf
            <button class="btn btn-outline is-danger" type="submit">{{ __('إلغاء التطبيق') }}</button>
          </form>
        @else
          <form class="inline-form" method="POST" action="{{ route('admin.announcements.apply', $announcement) }}" data-confirm="{{ __('تطبيق الإعلان الآن على سجل الحضور؟') }}">
            @csrf
            <button class="btn btn-primary" type="submit">{{ __('تطبيق على الحضور') }}</button>
          </form>
        @endif
      @endcan
      <a class="btn btn-ghost" href="{{ route('admin.announcements.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="card"><div class="card-body">
      <div class="stat-label">{{ __('الموظفون المستهدفون') }}</div>
      <div class="stat-value">{{ $targets->count() }}</div>
    </div></div>
    <div class="card"><div class="card-body">
      <div class="stat-label">{{ __('سجلات أُنشئت') }}</div>
      <div class="stat-value">{{ $announcement->records_count }}</div>
    </div></div>
    <div class="card"><div class="card-body">
      <div class="stat-label">{{ __('نوع الإجازة') }}</div>
      <div class="stat-value" style="font-size:18px">{{ $announcement->leaveType?->name_ar ?: __('بدون') }}</div>
    </div></div>
    <div class="card"><div class="card-body">
      <div class="stat-label">{{ __('الحالة') }}</div>
      <div class="stat-value" style="font-size:18px">{{ $announcement->applied_at ? __('مطبَّق') : __('غير مطبَّق') }}</div>
      <div class="small muted">{{ $announcement->applied_at?->format('Y-m-d H:i') }}</div>
    </div></div>
  </div>

  <div class="card mb-16">
    <div class="card-head"><div class="card-title">{{ __('تفاصيل الإعلان') }}</div></div>
    <div class="card-body">
      @if ($announcement->body)
        <p style="margin-top:0">{{ $announcement->body }}</p>
      @endif
      <div class="row wrap" style="gap:22px">
        <div><div class="small muted">{{ __('تسجيل الحضور') }}</div><b>{{ $announcement->marks_attendance ? __('نعم') : __('لا') }}</b></div>
        <div><div class="small muted">{{ __('كعطلة رسمية') }}</div><b>{{ $announcement->as_holiday ? __('نعم') : __('لا') }}</b></div>
        <div><div class="small muted">{{ __('خصم من الرصيد') }}</div><b>{{ $announcement->deducts_balance ? __('نعم') : __('لا') }}</b></div>
        <div><div class="small muted">{{ __('إشعار الموظفين') }}</div><b>{{ $announcement->notify_employees ? __('نعم') : __('لا') }}</b></div>
        <div><div class="small muted">{{ __('أنشأه') }}</div><b>{{ $announcement->creator?->name ?: '—' }}</b></div>
      </div>
      @if ($announcement->departments->isNotEmpty())
        <div class="mt-16">
          <div class="small muted">{{ __('الأقسام المستهدفة') }}</div>
          <div class="row wrap" style="gap:6px">
            @foreach ($announcement->departments as $department)
              <span class="badge b-neutral">{{ $department->name_ar }}</span>
            @endforeach
          </div>
        </div>
      @endif
      @if ($announcement->employees->isNotEmpty())
        <div class="mt-16">
          <div class="small muted">{{ __('الموظفون المستهدفون') }}</div>
          <div class="row wrap" style="gap:6px">
            @foreach ($announcement->employees as $employee)
              <span class="badge b-neutral">{{ $employee->employee_number }} — {{ $employee->full_name_ar }}</span>
            @endforeach
          </div>
        </div>
      @endif
      @if ($announcement->notes)
        <div class="mt-16"><div class="small muted">{{ __('ملاحظات') }}</div><div>{{ $announcement->notes }}</div></div>
      @endif
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div class="card-title">{{ __('سجلات الحضور المولّدة') }}</div>
      <div class="small muted">{{ __('أحدث 50 سجلاً') }}</div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th>{{ __('الموظف') }}</th><th>{{ __('التاريخ') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('ملاحظة') }}</th></tr>
        </thead>
        <tbody>
          @forelse ($records as $record)
            <tr>
              <td><b>{{ $record->employee?->full_name_ar }}</b><div class="sub">{{ $record->employee?->employee_number }}</div></td>
              <td class="num">{{ $record->work_date?->format('Y-m-d') }}</td>
              <td><span class="badge b-info">{{ $record->status?->getLabel() }}</span></td>
              <td class="small">{{ $record->notes }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="muted" style="text-align:center;padding:26px">{{ __('لم تُسجَّل أي سجلات بعد.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
