@php($employee = $employee ?? null)
<form method="POST" action="{{ $employee ? route('admin.employees.update', $employee) : route('admin.employees.store') }}">
  @csrf
  @if ($employee) @method('PUT') @endif

  <div class="card-title" style="font-size:13px;margin-bottom:10px">{{ __('البيانات الأساسية') }}</div>
  <div class="form-grid three">
    <div class="field"><label>{{ __('الرقم الوظيفي') }}</label><input class="input mono" name="employee_number" value="{{ old('employee_number', $employee?->employee_number) }}" required></div>
    <div class="field"><label>{{ __('الاسم بالعربية') }}</label><input class="input" name="full_name_ar" value="{{ old('full_name_ar', $employee?->full_name_ar) }}" required></div>
    <div class="field"><label>{{ __('الاسم بالإنجليزية') }}</label><input class="input" name="full_name_en" value="{{ old('full_name_en', $employee?->full_name_en) }}"></div>
    <div class="field"><label>{{ __('الهاتف') }}</label><input class="input mono" name="phone" value="{{ old('phone', $employee?->phone) }}"></div>
    <div class="field"><label>{{ __('البريد الإلكتروني') }}</label><input class="input mono" type="email" name="email" value="{{ old('email', $employee?->email) }}"></div>
    <div class="field"><label>{{ __('الرقم الوطني') }}</label><input class="input mono" name="national_id" value="{{ old('national_id', $employee?->national_id) }}"></div>
    <div class="field">
      <label>{{ __('الجنس') }}</label>
      <select class="select" name="gender">
        <option value="">{{ __('بدون') }}</option>
        <option value="male" @selected(old('gender', $employee?->gender?->value) === 'male')>{{ __('ذكر') }}</option>
        <option value="female" @selected(old('gender', $employee?->gender?->value) === 'female')>{{ __('أنثى') }}</option>
      </select>
    </div>
    <div class="field"><label>{{ __('تاريخ الميلاد') }}</label><input class="input mono" type="date" name="birth_date" value="{{ old('birth_date', $employee?->birth_date?->toDateString()) }}"></div>
    <div class="field"><label>{{ __('تاريخ التوظيف') }}</label><input class="input mono" type="date" name="hire_date" value="{{ old('hire_date', $employee?->hire_date?->toDateString() ?? now()->toDateString()) }}" required></div>
  </div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:10px">{{ __('التنظيم وموقع العمل') }}</div>
  <div class="form-grid three">
    <div class="field">
      <label>{{ __('القسم') }}</label>
      <select class="select" name="department_id">
        <option value="">{{ __('بدون') }}</option>
        @foreach ($departments as $department)
          <option value="{{ $department->id }}" @selected(old('department_id', $employee?->department_id) == $department->id)>{{ $department->name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('المسمى الوظيفي') }}</label>
      <select class="select" name="job_position_id">
        <option value="">{{ __('بدون') }}</option>
        @foreach ($positions as $position)
          <option value="{{ $position->id }}" @selected(old('job_position_id', $employee?->job_position_id) == $position->id)>{{ $position->title_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('موقع العمل') }}</label>
      <select class="select" name="work_location_id">
        <option value="">{{ __('بدون') }}</option>
        @foreach ($locations as $location)
          <option value="{{ $location->id }}" @selected(old('work_location_id', $employee?->work_location_id) == $location->id)>{{ $location->name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('جدول الدوام') }}</label>
      <select class="select" name="work_schedule_id">
        <option value="">{{ __('بدون') }}</option>
        @foreach ($schedules as $schedule)
          <option value="{{ $schedule->id }}" @selected(old('work_schedule_id', $employee?->work_schedule_id) == $schedule->id)>{{ $schedule->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('المدير المباشر') }}</label>
      <select class="select" name="manager_id">
        <option value="">{{ __('بدون') }}</option>
        @foreach ($managers as $manager)
          <option value="{{ $manager->id }}" @selected(old('manager_id', $employee?->manager_id) == $manager->id)>{{ $manager->full_name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('نوع الدوام') }}</label>
      <select class="select" name="employment_type" required>
        @foreach (['full_time' => __('دوام كامل'), 'part_time' => __('دوام جزئي'), 'contract' => __('عقد'), 'remote' => __('عن بُعد')] as $value => $label)
          <option value="{{ $value }}" @selected(old('employment_type', $employee?->employment_type?->value ?? 'full_time') === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
  </div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:10px">{{ __('أوقات الدوام والحالة') }}</div>
  <div class="form-grid three">
    <div class="field"><label>{{ __('ساعات العمل اليومية') }}</label><input class="input mono" type="number" step="0.5" min="1" max="24" name="daily_hours" value="{{ old('daily_hours', $employee?->daily_hours ?? 8) }}" required></div>
    <div class="field"><label>{{ __('بداية الدوام') }}</label><input class="input mono" type="time" name="start_time" value="{{ old('start_time', $employee?->start_time ? substr((string) $employee->start_time, 0, 5) : '08:00') }}" required></div>
    <div class="field"><label>{{ __('نهاية الدوام') }}</label><input class="input mono" type="time" name="end_time" value="{{ old('end_time', $employee?->end_time ? substr((string) $employee->end_time, 0, 5) : '16:00') }}" required></div>
    <div class="field"><label>{{ __('فترة السماح (دقائق)') }}</label><input class="input mono" type="number" min="0" max="120" name="grace_minutes" value="{{ old('grace_minutes', $employee?->grace_minutes ?? 15) }}" required></div>
    <div class="field">
      <label>{{ __('الحالة') }}</label>
      <select class="select" name="status" required>
        @foreach ($statuses as $status)
          <option value="{{ $status->value }}" @selected(old('status', $employee?->status?->value ?? 'active') === $status->value)>{{ $status->getLabel() }}</option>
        @endforeach
      </select>
    </div>
    <div class="field"><label>{{ __('تاريخ انتهاء الخدمة') }}</label><input class="input mono" type="date" name="termination_date" value="{{ old('termination_date', $employee?->termination_date?->toDateString()) }}"></div>
  </div>

  <div class="field mt-8"><label>{{ __('ملاحظات') }}</label><textarea class="input" name="notes" rows="3">{{ old('notes', $employee?->notes) }}</textarea></div>

  <div class="row mt-16">
    <button class="btn btn-primary" type="submit">{{ $employee ? __('حفظ التعديلات') : __('إضافة الموظف') }}</button>
    <a class="btn btn-ghost" href="{{ $employee ? route('admin.employees.show', $employee) : route('admin.employees.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
