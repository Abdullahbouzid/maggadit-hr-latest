@extends('admin.layout')
@section('title', __('شحن رصيد إجازات'))
@section('crumb', __('أرصدة الإجازات / شحن'))
@section('page', 'leave-balances')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('شحن / خصم رصيد إجازات') }}</h1>
      <p class="page-desc">{{ __('اختر نوع إجازة واحداً أو أكثر وحدّد الكمية لكل نوع. كل عملية تُسجَّل في سجل الحركات مع الرصيد قبل وبعد.') }}</p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.leave-balances.index') }}">{{ __('رجوع للأرصدة') }}</a></div>
  </div>

  @if ($errors->any())
    <div class="note" style="border-color:var(--danger-100);background:var(--danger-50);color:var(--danger-700);margin-bottom:16px">
      <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-alert"></use></svg>
      <div>{{ $errors->first() }}</div>
    </div>
  @endif

  <form method="POST" action="{{ route('admin.leave-balances.charge') }}" id="charge-form" data-confirm="{{ __('تأكيد شحن أو خصم رصيد الإجازات؟ سيتم تسجيل العملية في سجل الحركات.') }}">
    @csrf
    <div class="card mb-16">
      <div class="card-head"><div class="card-title">{{ __('بيانات العملية') }}</div></div>
      <div class="card-body">
        <div class="form-grid three">
          <div class="field">
            <label>{{ __('الموظف') }}</label>
            <select class="select" name="employee_id" required onchange="if(this.value){window.location='{{ route('admin.leave-balances.charge.form') }}?employee='+this.value}">
              <option value="">{{ __('اختر الموظف…') }}</option>
              @foreach ($employees as $item)
                <option value="{{ $item->id }}" @selected((int) old('employee_id', $selectedEmployee) === $item->id)>{{ $item->employee_number }} — {{ $item->full_name_ar }}</option>
              @endforeach
            </select>
            <div class="small muted mt-8">{{ __('اختر الموظف أولاً لعرض أرصده الحالية لكل نوع.') }}</div>
          </div>
          <div class="field">
            <label>{{ __('نوع العملية') }}</label>
            <select class="select" name="type" required>
              <option value="add" @selected(old('type') === 'add')>{{ __('إضافة') }}</option>
              <option value="deduct" @selected(old('type') === 'deduct')>{{ __('خصم') }}</option>
              <option value="correction" @selected(old('type') === 'correction')>{{ __('تصحيح') }}</option>
            </select>
          </div>
          <div class="field">
            <label>{{ __('الوحدة') }}</label>
            <select class="select" name="unit" required>
              <option value="days" @selected(old('unit') === 'days')>{{ __('أيام') }}</option>
              <option value="hours" @selected(old('unit') === 'hours')>{{ __('ساعات') }}</option>
              <option value="half_day" @selected(old('unit') === 'half_day')>{{ __('نصف يوم') }}</option>
            </select>
            <div class="small muted mt-8">{{ __('تُحوَّل الوحدة داخلياً إلى ساعات وفق ساعات الدوام اليومية للموظف.') }}</div>
          </div>
          <div class="field" style="grid-column:span 3">
            <label>{{ __('سبب العملية') }}</label>
            <input class="input" name="reason" value="{{ old('reason') }}" placeholder="{{ __('مثال: رصيد افتتاحي 2026 / تصحيح رصيد سابق') }}" required>
          </div>
        </div>
      </div>
    </div>

    <div class="card mb-16">
      <div class="card-head">
        <div>
          <div class="card-title">{{ __('أنواع الإجازات والكميات') }}</div>
          <div class="card-sub">{{ __('حدّد نوعاً واحداً على الأقل. يمكن تحديد عدة أنواع في عملية واحدة.') }}</div>
        </div>
        <button type="button" class="btn btn-ghost btn-sm" id="select-all">{{ __('تحديد الكل') }}</button>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th style="width:44px"></th>
              <th>{{ __('نوع الإجازة') }}</th>
              <th>{{ __('الرصيد الحالي (يوم)') }}</th>
              <th>{{ __('الرصيد الحالي (ساعة)') }}</th>
              <th style="width:160px">{{ __('الكمية') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($types as $type)
              @php($balance = $balances[$type->id] ?? null)
              @php($dailyHours = max(1, (float) ($employee?->daily_hours ?? 8)))
              <tr>
                <td><input type="checkbox" class="type-check" style="accent-color:var(--brand-500);width:16px;height:16px" data-target="qty-{{ $type->id }}" @checked(old('items.'.$type->id) !== null)></td>
                <td class="small">
                  <b>{{ $type->name_ar }}</b>
                  <div class="muted" style="font-size:11px">{{ $type->requires_approval ? __('يتطلب موافقة') : __('بدون موافقة') }} · {{ $type->deducts_balance ? __('يخصم من الرصيد') : __('لا يخصم') }}</div>
                </td>
                <td class="num">{{ $balance ? number_format($balance->balance_minutes / 60 / $dailyHours, 2) : '0.00' }}</td>
                <td class="num">{{ $balance ? number_format($balance->balance_minutes / 60, 1) : '0.0' }}</td>
                <td>
                  <input class="input mono" type="number" step="0.5" min="0.5" name="items[{{ $type->id }}]" id="qty-{{ $type->id }}" value="{{ old('items.'.$type->id) }}" placeholder="0" disabled>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="card-body">
        <div class="row">
          <button class="btn btn-primary" type="submit">{{ __('تنفيذ العملية') }}</button>
          <a class="btn btn-ghost" href="{{ route('admin.leave-balances.index') }}">{{ __('إلغاء') }}</a>
        </div>
      </div>
    </div>
  </form>

  @if ($recentTransactions->isNotEmpty())
    <div class="card">
      <div class="card-head">
        <div>
          <div class="card-title">{{ __('آخر حركات هذا الموظف') }}</div>
          <div class="card-sub">{{ $employee?->full_name_ar }}</div>
        </div>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.leave-balances.show', $employee) }}">{{ __('السجل الكامل') }}</a>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>{{ __('النوع') }}</th><th>{{ __('العملية') }}</th><th>{{ __('الكمية') }}</th><th>{{ __('قبل (س)') }}</th><th>{{ __('بعد (س)') }}</th><th>{{ __('السبب') }}</th><th>{{ __('التاريخ') }}</th></tr></thead>
          <tbody>
            @foreach ($recentTransactions as $tx)
              <tr>
                <td class="small">{{ $tx->leaveType?->name_ar }}</td>
                <td><span class="badge {{ in_array($tx->type->value, ['add', 'accrual'], true) ? 'b-success' : ($tx->type->value === 'deduct' ? 'b-danger' : 'b-info') }}">{{ $tx->type->getLabel() }}</span></td>
                <td class="num">{{ rtrim(rtrim(number_format((float) $tx->quantity, 2), '0'), '.') }} {{ ['days' => __('يوم'), 'hours' => __('ساعة'), 'half_day' => __('نصف يوم')][$tx->unit->value] ?? '' }}</td>
                <td class="num">{{ number_format($tx->balance_before_minutes / 60, 1) }}</td>
                <td class="num">{{ number_format($tx->balance_after_minutes / 60, 1) }}</td>
                <td class="small">{{ $tx->reason }}</td>
                <td class="num small">{{ $tx->created_at?->format('Y-m-d H:i') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

  <script>
    (function () {
      const toggle = (check) => {
        const input = document.getElementById(check.dataset.target);
        if (!input) return;
        input.disabled = !check.checked;
        if (check.checked && !input.value) input.value = '1';
        if (!check.checked) input.value = '';
      };
      document.querySelectorAll('.type-check').forEach((check) => {
        toggle(check);
        check.addEventListener('change', () => toggle(check));
      });
      document.getElementById('select-all')?.addEventListener('click', () => {
        const checks = [...document.querySelectorAll('.type-check')];
        const allOn = checks.every((c) => c.checked);
        checks.forEach((c) => { c.checked = !allOn; toggle(c); });
      });
    })();
  </script>
@endsection
