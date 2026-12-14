@extends('admin.layout')
@section('title', __('طلب إجازة'))
@section('crumb', __('طلبات الإجازات / عرض'))
@section('page', 'leave-requests')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('طلب إجازة:') }} {{ $leave->employee?->full_name_ar }}</h1>
      <p class="page-desc mono">{{ $leave->employee?->employee_number }} · {{ $leave->leaveType?->name_ar }} · {{ $leave->start_date?->format('Y-m-d') }} — {{ $leave->end_date?->format('Y-m-d') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.employees.show', $leave->employee) }}">{{ __('ملف الموظف') }}</a>
      @if ($leave->status->value === 'pending')
        @can('leave-requests.approve')
          <a class="btn btn-outline" href="{{ route('admin.leave-requests.reject.form', $leave) }}">{{ __('رفض الطلب') }}</a>
          <form class="inline-form" method="POST" action="{{ route('admin.leave-requests.approve', $leave) }}">
            @csrf
            <button class="btn btn-success" type="submit">{{ __('اعتماد الطلب') }}</button>
          </form>
        @endcan
      @endif
      @can('leave-requests.delete')
        @include('admin.partials.delete-form', [
          'action' => route('admin.leave-requests.destroy', $leave),
          'confirm' => __('حذف طلب الإجازة').' '.$leave->id.'؟',
          'buttonClass' => 'btn btn-outline is-danger',
        ])
      @endcan
      <a class="btn btn-ghost" href="{{ route('admin.leave-requests.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('المدة') }}</div><div class="stat-value" style="font-size:22px">{{ rtrim(rtrim(number_format((float) $leave->days, 2), '0'), '.') }} <small>{{ __('يوم') }}</small></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الساعات') }}</div><div class="stat-value" style="font-size:22px">{{ rtrim(rtrim(number_format((float) $leave->hours, 2), '0'), '.') }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الحالة') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $leave->status->getLabel() }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('تاريخ التقديم') }}</div><div class="stat-value mono" style="font-size:15px;margin-top:6px">{{ $leave->submitted_at?->format('Y-m-d H:i') ?? '—' }}</div></div></div></div>
  </div>

  <div class="split-even">
    <div class="card">
      <div class="card-head"><div class="card-title">{{ __('بيانات الطلب') }}</div></div>
      <div class="card-body">
        <div class="form-grid two">
          <div><div class="stat-label">{{ __('نوع الإجازة') }}</div><div>{{ $leave->leaveType?->name_ar }}</div></div>
          <div><div class="stat-label">{{ __('الوحدة') }}</div><div>{{ $leave->unit?->getLabel() ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('من') }}</div><div class="mono">{{ $leave->start_date?->format('Y-m-d') }}</div></div>
          <div><div class="stat-label">{{ __('إلى') }}</div><div class="mono">{{ $leave->end_date?->format('Y-m-d') }}</div></div>
          <div><div class="stat-label">{{ __('القسم') }}</div><div>{{ $leave->employee?->department?->name_ar ?? '—' }}</div></div>
          <div><div class="stat-label">{{ __('موقع العمل') }}</div><div>{{ $leave->employee?->workLocation?->name_ar ?? '—' }}</div></div>
          <div style="grid-column:1/-1"><div class="stat-label">{{ __('سبب الإجازة') }}</div><div>{{ $leave->reason ?? '—' }}</div></div>
          @if ($leave->attachment_path)
            <div style="grid-column:1/-1"><div class="stat-label">{{ __('المرفق') }}</div><a href="{{ asset('storage/'.$leave->attachment_path) }}" target="_blank">{{ __('عرض المرفق') }}</a></div>
          @endif
          @if ($leave->decision_notes)
            <div style="grid-column:1/-1"><div class="stat-label">{{ __('ملاحظات القرار') }}</div><div>{{ $leave->decision_notes }}</div></div>
          @endif
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title">{{ __('مسار الموافقات') }}</div></div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>{{ __('المستوى') }}</th><th>{{ __('المعتمِد') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('ملاحظات') }}</th><th>{{ __('التاريخ') }}</th></tr></thead>
          <tbody>
            @forelse ($leave->approvals->sortBy('level') as $approval)
              <tr>
                <td class="num">{{ $approval->level }}</td>
                <td class="small">{{ $approval->approver?->name ?? '—' }}</td>
                <td class="small">{{ $approval->status }}</td>
                <td class="small">{{ $approval->notes ?? '—' }}</td>
                <td class="num small">{{ $approval->acted_at?->format('Y-m-d H:i') ?? '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد موافقات مسجّلة.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($leave->decidedBy)
        <div class="card-body small muted">{{ __('القرار النهائي بواسطة') }} {{ $leave->decidedBy->name }} {{ __('في') }} {{ $leave->decided_at?->format('Y-m-d H:i') }}</div>
      @endif
    </div>
  </div>
@endsection
