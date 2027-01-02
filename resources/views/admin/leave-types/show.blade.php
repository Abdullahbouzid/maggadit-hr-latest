@extends('admin.layout')
@section('title', __('نوع إجازة'))
@section('crumb', __('أنواع الإجازات / عرض'))
@section('page', 'leave-types')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ $leaveType->name_ar }}</h1><p class="page-desc mono">{{ $leaveType->code }} · {{ $leaveType->name_en }}</p></div>
    <div class="page-actions">
      <a class="btn btn-primary" href="{{ route('admin.leave-types.edit', $leaveType) }}">{{ __('تعديل') }}</a>
      @can('leave-types.delete')
        @include('admin.partials.delete-form', [
          'action' => route('admin.leave-types.destroy', $leaveType),
          'confirm' => __('حذف نوع الإجازة').' '.$leaveType->name_ar.'؟',
          'buttonClass' => 'btn btn-outline is-danger',
        ])
      @endcan
      <a class="btn btn-ghost" href="{{ route('admin.leave-types.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الرصيد السنوي') }}</div><div class="stat-value" style="font-size:22px">{{ rtrim(rtrim(number_format((float) $leaveType->annual_days, 2), '0'), '.') }} <small>{{ __('يوم') }}</small></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('حد الترحيل') }}</div><div class="stat-value" style="font-size:22px">{{ rtrim(rtrim(number_format((float) $leaveType->max_carry_over_days, 2), '0'), '.') }} <small>{{ __('يوم') }}</small></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('أرصدة مسجّلة') }}</div><div class="stat-value" style="font-size:22px">{{ $balancesCount }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('طلبات معتمدة') }}</div><div class="stat-value" style="font-size:22px">{{ $approvedCount }}</div></div></div></div>
  </div>

  <div class="card mb-16">
    <div class="card-head"><div class="card-title">{{ __('إعدادات النوع') }}</div></div>
    <div class="card-body">
      <div class="form-grid three">
        <div><div class="stat-label">{{ __('تحتاج موافقة') }}</div><div>{{ $leaveType->requires_approval ? __('نعم') : __('لا') }}</div></div>
        <div><div class="stat-label">{{ __('تخصم من الرصيد') }}</div><div>{{ $leaveType->deducts_balance ? __('نعم') : __('لا') }}</div></div>
        <div><div class="stat-label">{{ __('طريقة الاستحقاق') }}</div><div>{{ $leaveType->accrual_mode?->getLabel() ?? __('سنوي') }}</div></div>
        <div><div class="stat-label">{{ __('ترحيل الرصيد') }}</div><div>{{ $leaveType->carry_over ? __('نعم') : __('لا') }}</div></div>
        <div><div class="stat-label">{{ __('تحتسب العطلات') }}</div><div>{{ $leaveType->counts_holidays ? __('نعم') : __('لا') }}</div></div>
        <div><div class="stat-label">{{ __('تحتسب أيام الراحة') }}</div><div>{{ $leaveType->counts_weekends ? __('نعم') : __('لا') }}</div></div>
        <div><div class="stat-label">{{ __('مدفوعة الأجر') }}</div><div>{{ $leaveType->is_paid ? __('نعم') : __('لا') }}</div></div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">{{ __('آخر الطلبات على هذا النوع') }}</div>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.leave-requests.index', ['type' => $leaveType->id]) }}">{{ __('كل الطلبات') }}</a>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('من') }}</th><th>{{ __('إلى') }}</th><th>{{ __('المدة') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($requests as $leave)
            <tr>
              <td class="small">{{ $leave->employee?->full_name_ar }}</td>
              <td class="num small">{{ $leave->start_date?->format('Y-m-d') }}</td>
              <td class="num small">{{ $leave->end_date?->format('Y-m-d') }}</td>
              <td class="num">{{ rtrim(rtrim(number_format((float) $leave->days, 2), '0'), '.') }}</td>
              <td class="small">{{ $leave->status->getLabel() }}</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.leave-requests.show', $leave) }}">{{ __('عرض') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="6" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد طلبات.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
