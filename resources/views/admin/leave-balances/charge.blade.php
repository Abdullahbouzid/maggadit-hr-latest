@extends('admin.layout')
@section('title', __('شحن رصيد إجازات'))
@section('crumb', __('أرصدة الإجازات / شحن'))
@section('page', 'leave-balances')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('شحن / خصم رصيد إجازات') }}</h1>
      <p class="page-desc">{{ __('يدعم الأيام والساعات ونصف اليوم وفق ساعات الدوام اليومية للموظف — كل عملية تُسجَّل في سجل الحركات.') }}</p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.leave-balances.index') }}">{{ __('رجوع للأرصدة') }}</a></div>
  </div>

  <div class="card" style="max-width:1000px">
    <div class="card-body">
      <form method="POST" action="{{ route('admin.leave-balances.charge') }}">
        @csrf
        <div class="form-grid three">
          <div class="field">
            <label>{{ __('الموظف') }}</label>
            <select class="select" name="employee_id" required>
              <option value="">{{ __('اختر الموظف…') }}</option>
              @foreach ($employees as $employee)
                <option value="{{ $employee->id }}" @selected((int) old('employee_id', $selectedEmployee) === $employee->id)>{{ $employee->employee_number }} — {{ $employee->full_name_ar }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label>{{ __('نوع الإجازة') }}</label>
            <select class="select" name="leave_type_id" required>
              @foreach ($types as $type)
                <option value="{{ $type->id }}" @selected(old('leave_type_id') == $type->id)>{{ $type->name_ar }}</option>
              @endforeach
            </select>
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
            <label>{{ __('الكمية') }}</label>
            <input class="input mono" type="number" step="0.5" min="0.5" name="quantity" value="{{ old('quantity', 1) }}" required>
          </div>
          <div class="field">
            <label>{{ __('الوحدة') }}</label>
            <select class="select" name="unit" required>
              <option value="days" @selected(old('unit') === 'days')>{{ __('أيام') }}</option>
              <option value="hours" @selected(old('unit') === 'hours')>{{ __('ساعات') }}</option>
              <option value="half_day" @selected(old('unit') === 'half_day')>{{ __('نصف يوم') }}</option>
            </select>
          </div>
          <div class="field">
            <label>{{ __('سبب العملية') }}</label>
            <input class="input" name="reason" value="{{ old('reason') }}" placeholder="{{ __('مثال: رصيد افتتاحي 2026') }}" required>
          </div>
        </div>
        <div class="row mt-16">
          <button class="btn btn-primary" type="submit">{{ __('تنفيذ العملية') }}</button>
          <a class="btn btn-ghost" href="{{ route('admin.leave-balances.index') }}">{{ __('إلغاء') }}</a>
        </div>
      </form>
    </div>
  </div>
@endsection
