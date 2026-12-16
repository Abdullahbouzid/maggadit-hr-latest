@php($schedule = $schedule ?? null)
<form method="POST" action="{{ $schedule ? route('admin.schedules.update', $schedule) : route('admin.schedules.store') }}">
  @csrf
  @if ($schedule) @method('PUT') @endif

  <div class="form-grid three">
    <div class="field"><label>{{ __('اسم الجدول') }}</label><input class="input" name="name" value="{{ old('name', $schedule?->name) }}" placeholder="{{ __('دوام إداري صباحي') }}" required></div>
    <div class="field"><label>{{ __('الاسم بالإنجليزية') }}</label><input class="input" name="name_en" value="{{ old('name_en', $schedule?->name_en) }}" placeholder="Morning Shift"></div>
    <div class="field"><label>{{ __('الرمز') }}</label><input class="input mono" name="code" value="{{ old('code', $schedule?->code) }}" placeholder="MOR"></div>
    <div class="field">
      <label>{{ __('نوع الدوام') }}</label>
      <select class="select" name="type" required>
        @foreach (['fixed' => __('دوام ثابت'), 'shift' => __('ورديات'), 'flexible' => __('دوام مرن')] as $value => $label)
          <option value="{{ $value }}" @selected(old('type', $schedule?->type?->value ?? 'fixed') === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field"><label>{{ __('ساعات العمل اليومية') }}</label><input class="input mono" type="number" step="0.25" min="1" max="24" name="daily_hours" value="{{ old('daily_hours', $schedule?->daily_hours ?? 8) }}" required></div>
    <div class="field"><label>{{ __('فترة السماح (دقائق)') }}</label><input class="input mono" type="number" min="0" max="180" name="grace_minutes" value="{{ old('grace_minutes', $schedule?->grace_minutes ?? 15) }}" required></div>
    <div class="field"><label>{{ __('بداية الدوام') }}</label><input class="input mono" type="time" name="start_time" value="{{ old('start_time', $schedule?->start_time ? substr((string) $schedule->start_time, 0, 5) : '08:00') }}" required></div>
    <div class="field"><label>{{ __('نهاية الدوام') }}</label><input class="input mono" type="time" name="end_time" value="{{ old('end_time', $schedule?->end_time ? substr((string) $schedule->end_time, 0, 5) : '16:00') }}" required></div>
    <div class="field"><label>{{ __('الاستراحة (دقائق)') }}</label><input class="input mono" type="number" min="0" max="300" name="break_minutes" value="{{ old('break_minutes', $schedule?->break_minutes ?? 60) }}" required></div>
  </div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:10px">{{ __('وقت البصمة والسياسات') }}</div>
  <div class="form-grid">
    <div class="field"><label>{{ __('بداية وقت البصمة (حضور)') }}</label><input class="input mono" type="time" name="punch_in_from" value="{{ old('punch_in_from', $schedule?->punch_in_from ? substr((string) $schedule->punch_in_from, 0, 5) : '') }}"></div>
    <div class="field"><label>{{ __('نهاية وقت البصمة (حضور)') }}</label><input class="input mono" type="time" name="punch_in_to" value="{{ old('punch_in_to', $schedule?->punch_in_to ? substr((string) $schedule->punch_in_to, 0, 5) : '') }}"></div>
    <div class="field"><label>{{ __('بداية وقت بصمة الانصراف') }}</label><input class="input mono" type="time" name="punch_out_from" value="{{ old('punch_out_from', $schedule?->punch_out_from ? substr((string) $schedule->punch_out_from, 0, 5) : '') }}"></div>
    <div class="field"><label>{{ __('نهاية وقت بصمة الانصراف') }}</label><input class="input mono" type="time" name="punch_out_to" value="{{ old('punch_out_to', $schedule?->punch_out_to ? substr((string) $schedule->punch_out_to, 0, 5) : '') }}"></div>
    <div class="field"><label>{{ __('سماح الانصراف المبكر (دقائق)') }}</label><input class="input mono" type="number" min="0" max="180" name="early_leave_grace_minutes" value="{{ old('early_leave_grace_minutes', $schedule?->early_leave_grace_minutes ?? 0) }}"></div>
    <div class="field"><label>{{ __('الحد الأدنى للعمل الإضافي (دقائق)') }}</label><input class="input mono" type="number" min="0" max="240" name="overtime_minimum_minutes" value="{{ old('overtime_minimum_minutes', $schedule?->overtime_minimum_minutes ?? config('hr.attendance.overtime_minimum_minutes', 30)) }}"></div>
    <div class="field"><label>{{ __('ملاحظات') }}</label><input class="input" name="notes" value="{{ old('notes', $schedule?->notes) }}"></div>
    <div class="field">
      <label>{{ __('خيارات') }}</label>
      <div class="row wrap" style="gap:14px;height:42px;align-items:center">
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $schedule?->is_default)) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('افتراضي') }}</label>
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $schedule?->is_active ?? true)) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('مفعّل') }}</label>
      </div>
    </div>
  </div>
  <div class="window-legend">
    <span>{{ __('• لا يُقبل الحضور قبل «بداية وقت البصمة» ولا بعد «نهايتها»، ويُحسب التأخير تلقائياً بعد فترة السماح.') }}</span>
    <span>{{ __('• تجاوز «نهاية وقت بصمة الانصراف» يمنع التسجيل ويوجب تسجيلاً يدوياً من الإدارة.') }}</span>
  </div>

  <div class="divider mt-16"></div>
  <div class="row between" style="align-items:center;margin-bottom:10px">
    <div class="card-title" style="font-size:13px">{{ __('أيام العمل والأوقات لكل يوم') }}</div>
    <div class="small muted">{{ __('أي يوم بدون علامة = راحة أسبوعية. الجمعة والسبت يومان عاديان إن فعّلتهما.') }}</div>
  </div>

  <div class="row wrap" style="gap:8px;margin-bottom:10px;align-items:center">
    <span class="small muted">{{ __('اختيار سريع:') }}</span>
    <button type="button" class="btn btn-ghost btn-sm" data-day-preset="0,1,2,3,4">{{ __('الأحد – الخميس') }}</button>
    <button type="button" class="btn btn-ghost btn-sm" data-day-preset="6,0,1,2,3,4">{{ __('السبت – الخميس') }}</button>
    <button type="button" class="btn btn-ghost btn-sm" data-day-preset="1,2,3,4,5">{{ __('الإثنين – الجمعة') }}</button>
    <button type="button" class="btn btn-ghost btn-sm" data-day-preset="0,1,2,3,4,5,6">{{ __('كل الأيام (٧)') }}</button>
  </div>

  <div class="table-wrap">
    <table class="tbl day-grid">
      <thead>
        <tr>
          <th>{{ __('اليوم') }}</th><th>{{ __('دوام') }}</th><th>{{ __('من') }}</th><th>{{ __('إلى') }}</th><th>{{ __('سماح') }}</th><th>{{ __('استراحة') }}</th>
          <th>{{ __('بصمة من') }}</th><th>{{ __('بصمة إلى') }}</th><th>{{ __('انصراف من') }}</th><th>{{ __('انصراف إلى') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          @php($w = $row['weekday'])
          @php($on = old('days.'.$w.'.is_working_day', $row['is_working_day']))
          <tr class="{{ $on ? '' : 'is-off' }}">
            <td class="day-name">{{ $dayNames[$w] }}</td>
            <td><input type="checkbox" name="days[{{ $w }}][is_working_day]" value="1" @checked($on) style="accent-color:var(--brand-500);width:16px;height:16px"></td>
            <td><input class="input mono" type="time" name="days[{{ $w }}][start_time]" value="{{ old('days.'.$w.'.start_time', $row['start_time']) }}"></td>
            <td><input class="input mono" type="time" name="days[{{ $w }}][end_time]" value="{{ old('days.'.$w.'.end_time', $row['end_time']) }}"></td>
            <td><input class="input mono" type="number" min="0" max="180" name="days[{{ $w }}][grace_minutes]" value="{{ old('days.'.$w.'.grace_minutes', $row['grace_minutes']) }}"></td>
            <td><input class="input mono" type="number" min="0" max="300" name="days[{{ $w }}][break_minutes]" value="{{ old('days.'.$w.'.break_minutes', $row['break_minutes']) }}"></td>
            <td><input class="input mono" type="time" name="days[{{ $w }}][punch_in_from]" value="{{ old('days.'.$w.'.punch_in_from', $row['punch_in_from']) }}"></td>
            <td><input class="input mono" type="time" name="days[{{ $w }}][punch_in_to]" value="{{ old('days.'.$w.'.punch_in_to', $row['punch_in_to']) }}"></td>
            <td><input class="input mono" type="time" name="days[{{ $w }}][punch_out_from]" value="{{ old('days.'.$w.'.punch_out_from', $row['punch_out_from']) }}"></td>
            <td><input class="input mono" type="time" name="days[{{ $w }}][punch_out_to]" value="{{ old('days.'.$w.'.punch_out_to', $row['punch_out_to']) }}"></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div class="row between mt-16">
    <button class="btn btn-primary" type="submit">{{ $schedule ? __('حفظ التعديلات') : __('إنشاء الجدول') }}</button>
    <a class="btn btn-ghost" href="{{ $schedule ? route('admin.schedules.show', $schedule) : route('admin.schedules.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>

<script>
  document.querySelectorAll('[data-day-preset]').forEach(function (button) {
    button.addEventListener('click', function () {
      var preset = button.dataset.dayPreset.split(',');
      document.querySelectorAll('input[name^="days["][name$="[is_working_day]"]').forEach(function (box) {
        var match = box.name.match(/days\[(\d)\]/);
        if (!match) return;
        box.checked = preset.indexOf(match[1]) !== -1;
        var row = box.closest('tr');
        if (row) row.classList.toggle('is-off', !box.checked);
      });
    });
  });
</script>
