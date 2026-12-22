@php($permission = $permission ?? null)
<form method="POST" action="{{ route('admin.permissions.store') }}" enctype="multipart/form-data">
  @csrf
  <div class="form-grid three">
    <div class="field">
      <label>{{ __('الموظف') }}</label>
      <select class="select" name="employee_id" required>
        <option value="">{{ __('اختر الموظف') }}</option>
        @foreach ($employees as $employee)
          <option value="{{ $employee->id }}" @selected(old('employee_id', $selectedEmployee) == $employee->id)>{{ $employee->full_name_ar }} — {{ $employee->employee_number }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('نوع الإذن') }}</label>
      <select class="select" name="attendance_permission_type_id" required>
        <option value="">{{ __('اختر النوع') }}</option>
        @foreach ($types as $type)
          <option value="{{ $type->id }}" @selected(old('attendance_permission_type_id') == $type->id)>{{ $type->name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field"><label>{{ __('التاريخ') }}</label><input class="input mono" type="date" name="work_date" value="{{ old('work_date', now()->toDateString()) }}" required></div>
    <div class="field"><label>{{ __('من الساعة') }}</label><input class="input mono" type="time" name="from_time" value="{{ old('from_time', '09:00') }}" required></div>
    <div class="field"><label>{{ __('إلى الساعة') }}</label><input class="input mono" type="time" name="to_time" value="{{ old('to_time', '11:00') }}" required></div>
    <div class="field"><label>{{ __('المرفق (اختياري)') }}</label><input class="input" type="file" name="attachment" accept="image/*,.pdf"></div>
  </div>
  <div class="field mt-8"><label>{{ __('سبب الإذن') }}</label><textarea class="input" name="reason" rows="3">{{ old('reason') }}</textarea></div>
  <div class="row mt-16">
    <button class="btn btn-primary" type="submit">{{ __('حفظ الإذن') }}</button>
    <a class="btn btn-ghost" href="{{ route('admin.permissions.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
