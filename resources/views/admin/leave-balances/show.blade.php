@extends('admin.layout')
@section('title', __('رصيد إجازات موظف'))
@section('crumb', __('أرصدة الإجازات / عرض'))
@section('page', 'leave-balances')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $employee->full_name_ar }}</h1>
      <p class="page-desc mono">{{ $employee->employee_number }} · {{ $employee->department?->name_ar ?? __('بدون قسم') }} · {{ $employee->workLocation?->name_ar ?? __('بدون موقع') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.employees.show', $employee) }}">{{ __('ملف الموظف') }}</a>
      <a class="btn btn-primary" href="{{ route('admin.leave-balances.charge.form', ['employee' => $employee->id]) }}">{{ __('شحن / خصم') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.leave-balances.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head"><div class="card-title">{{ __('الأرصدة الحالية') }}</div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('نوع الإجازة') }}</th><th>{{ __('السنة') }}</th><th>{{ __('طريقة الاستحقاق') }}</th><th>{{ __('الرصيد (يوم)') }}</th><th>{{ __('الرصيد (ساعة)') }}</th><th>{{ __('المستخدم (يوم)') }}</th><th>{{ __('المرحّل (يوم)') }}</th><th>{{ __('ترحيل للسنة التالية') }}</th></tr></thead>
        <tbody>
          @forelse ($balances as $balance)
            <tr>
              <td class="small">{{ $balance->leaveType?->name_ar }}</td>
              <td class="num">{{ $balance->year }}</td>
              <td class="small">{{ $balance->leaveType?->accrual_mode?->getLabel() ?? __('سنوي') }}</td>
              <td class="num"><b>{{ number_format($balance->balance_minutes / 60 / max(1, (float) $employee->daily_hours), 2) }}</b></td>
              <td class="num">{{ number_format($balance->balance_minutes / 60, 1) }}</td>
              <td class="num">{{ number_format($balance->used_minutes / 60 / max(1, (float) $employee->daily_hours), 2) }}</td>
              <td class="num">{{ number_format($balance->carried_minutes / 60 / max(1, (float) $employee->daily_hours), 2) }}</td>
              <td class="small">{{ $balance->leaveType?->carry_over ? (($balance->leaveType?->max_carry_over_days ?? 0) > 0 ? __('نعم — بحد أقصى') . ' ' . rtrim(rtrim(number_format((float) $balance->leaveType->max_carry_over_days, 2), '0'), '.') . ' ' . __('يوم') : __('نعم — كامل الرصيد')) : __('لا') }}</td>
            </tr>
          @empty
            <tr><td colspan="8" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد أرصدة.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">{{ __('سجل الحركات (آخر 30)') }}</div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('النوع') }}</th><th>{{ __('العملية') }}</th><th>{{ __('الكمية') }}</th><th>{{ __('قبل (س)') }}</th><th>{{ __('بعد (س)') }}</th><th>{{ __('السبب') }}</th><th>{{ __('المنفّذ') }}</th><th>{{ __('التاريخ') }}</th></tr></thead>
        <tbody>
          @forelse ($transactions as $tx)
            <tr>
              <td class="small">{{ $tx->leaveType?->name_ar }}</td>
              <td><span class="badge {{ in_array($tx->type->value, ['add', 'accrual'], true) ? 'b-success' : ($tx->type->value === 'deduct' ? 'b-danger' : 'b-info') }}">{{ $tx->type->getLabel() }}</span></td>
              <td class="num">{{ rtrim(rtrim(number_format((float) $tx->quantity, 2), '0'), '.') }} {{ ['days' => __('يوم'), 'hours' => __('ساعة'), 'half_day' => __('نصف يوم')][$tx->unit->value] ?? '' }}</td>
              <td class="num">{{ number_format($tx->balance_before_minutes / 60, 1) }}</td>
              <td class="num">{{ number_format($tx->balance_after_minutes / 60, 1) }}</td>
              <td class="small">{{ $tx->reason }}</td>
              <td class="small">{{ $tx->createdBy?->name ?? __('النظام') }}</td>
              <td class="num small">{{ $tx->created_at?->format('Y-m-d H:i') }}</td>
            </tr>
          @empty
            <tr><td colspan="8" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد حركات.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
