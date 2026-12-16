@php($announcement = $announcement ?? null)
<form method="POST" action="{{ $announcement ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}">
  @csrf
  @if ($announcement) @method('PUT') @endif

  @if ($errors->any())
    <div class="card mb-16" style="border-color:var(--danger-500);background:var(--danger-100)">
      <ul style="margin:0;padding-inline-start:18px;color:var(--danger-600)">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="form-grid three">
    <div class="field">
      <label>{{ __('عنوان الإعلان بالعربية') }}</label>
      <input class="input" name="title_ar" value="{{ old('title_ar', $announcement?->title_ar) }}" required>
    </div>
    <div class="field">
      <label>{{ __('العنوان بالإنجليزية') }}</label>
      <input class="input" name="title_en" value="{{ old('title_en', $announcement?->title_en) }}">
    </div>
    <div class="field">
      <label>{{ __('نوع الإجازة') }}</label>
      <select class="select" name="leave_type_id">
        <option value="">{{ __('بدون نوع (إعلان فقط)') }}</option>
        @foreach ($leaveTypes as $type)
          <option value="{{ $type->id }}" @selected((int) old('leave_type_id', $announcement?->leave_type_id) === $type->id)>{{ $type->name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('من تاريخ') }}</label>
      <input class="input mono" type="date" name="start_date" value="{{ old('start_date', $announcement?->start_date?->toDateString()) }}" required>
    </div>
    <div class="field">
      <label>{{ __('إلى تاريخ') }}</label>
      <input class="input mono" type="date" name="end_date" value="{{ old('end_date', $announcement?->end_date?->toDateString()) }}" required>
    </div>
    <div class="field">
      <label>{{ __('ملاحظات داخلية') }}</label>
      <input class="input" name="notes" value="{{ old('notes', $announcement?->notes) }}">
    </div>
  </div>

  <div class="form-grid two mt-8">
    <div class="field">
      <label>{{ __('نص الإعلان بالعربية') }}</label>
      <textarea class="input" name="body_ar" rows="3">{{ old('body_ar', $announcement?->body_ar) }}</textarea>
    </div>
    <div class="field">
      <label>{{ __('نص الإعلان بالإنجليزية') }}</label>
      <textarea class="input" name="body_en" rows="3">{{ old('body_en', $announcement?->body_en) }}</textarea>
    </div>
  </div>

  <div class="field mt-8">
    <label>{{ __('الفئة المستهدفة') }}</label>
    <select class="select" name="target_type" id="announcement-target">
      @foreach (['all' => __('جميع الموظفين'), 'departments' => __('أقسام محددة'), 'employees' => __('موظفون محددون')] as $value => $label)
        <option value="{{ $value }}" @selected(old('target_type', $announcement?->target_type ?? 'all') === $value)>{{ $label }}</option>
      @endforeach
    </select>
  </div>

  <div class="form-grid two mt-8" id="announcement-departments">
    <div class="field">
      <label>{{ __('الأقسام') }}</label>
      <select class="select" name="departments[]" multiple size="6">
        @foreach ($departments as $department)
          <option value="{{ $department->id }}" @selected(in_array($department->id, old('departments', $announcement?->departments->pluck('id')->all() ?? [])))>{{ $department->name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('الموظفون') }}</label>
      <select class="select" name="employees[]" multiple size="6">
        @foreach ($employees as $employee)
          <option value="{{ $employee->id }}" @selected(in_array($employee->id, old('employees', $announcement?->employees->pluck('id')->all() ?? [])))>
            {{ $employee->employee_number }} — {{ $employee->full_name_ar }}
          </option>
        @endforeach
      </select>
    </div>
  </div>

  <div class="row wrap mt-16" style="gap:18px">
    <label class="small" style="display:flex;gap:6px;align-items:center">
      <input type="checkbox" name="marks_attendance" value="1" @checked(old('marks_attendance', $announcement?->marks_attendance ?? true)) style="accent-color:var(--brand-500);width:16px;height:16px">
      {{ __('تسجيل الأيام كإجازة في سجل الحضور') }}
    </label>
    <label class="small" style="display:flex;gap:6px;align-items:center">
      <input type="checkbox" name="as_holiday" value="1" @checked(old('as_holiday', $announcement?->as_holiday)) style="accent-color:var(--brand-500);width:16px;height:16px">
      {{ __('تسجيلها كعطلة رسمية بدل إجازة') }}
    </label>
    <label class="small" style="display:flex;gap:6px;align-items:center">
      <input type="checkbox" name="deducts_balance" value="1" @checked(old('deducts_balance', $announcement?->deducts_balance)) style="accent-color:var(--brand-500);width:16px;height:16px">
      {{ __('خصم المدة من رصيد نوع الإجازة') }}
    </label>
    <label class="small" style="display:flex;gap:6px;align-items:center">
      <input type="checkbox" name="notify_employees" value="1" @checked(old('notify_employees', $announcement?->notify_employees ?? true)) style="accent-color:var(--brand-500);width:16px;height:16px">
      {{ __('إرسال إشعار لكل موظف مستهدف') }}
    </label>
  </div>

  <p class="small muted mt-8">
    {{ __('لا تُعدَّل سجلات الحضور الموجودة مسبقاً (بصمة أو إجازة معتمدة)؛ يُسجَّل الإعلان فقط للأيام الفارغة وأيام الدوام.') }}
  </p>

  <div class="row mt-16">
    <button class="btn btn-primary" type="submit">{{ $announcement ? __('حفظ التعديلات') : __('نشر الإعلان') }}</button>
    <a class="btn btn-ghost" href="{{ $announcement ? route('admin.announcements.show', $announcement) : route('admin.announcements.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>

<script>
  (function () {
    const target = document.getElementById('announcement-target');
    const block = document.getElementById('announcement-departments');
    if (!target || !block) return;
    const sync = () => { block.style.display = target.value === 'all' ? 'none' : ''; };
    target.addEventListener('change', sync);
    sync();
  })();
</script>
