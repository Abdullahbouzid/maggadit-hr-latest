@php($shift = $shift ?? null)
<form method="POST" action="{{ $shift ? route('admin.shifts.update', $shift) : route('admin.shifts.store') }}">
  @csrf
  @if ($shift) @method('PUT') @endif
  <div class="form-grid three">
    <div class="field">
      <label>{{ __('الجدول التابع') }}</label>
      <select class="select" name="work_schedule_id" required>
        <option value="">{{ __('اختر الجدول') }}</option>
        @foreach ($schedules as $schedule)
          <option value="{{ $schedule->id }}" @selected((int) old('work_schedule_id', $shift?->work_schedule_id ?? $scheduleId ?? 0) === $schedule->id)>{{ $schedule->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="field"><label>{{ __('اسم النوع') }}</label><input class="input" name="name" value="{{ old('name', $shift?->name) }}" placeholder="{{ __('صباحي') }}" required></div>
    <div class="field">
      <label>{{ __('الحالة') }}</label>
      <label class="row" style="gap:8px;align-items:center;height:42px">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $shift?->is_active ?? true)) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('مفعّل') }}
      </label>
    </div>
    <div class="field"><label>{{ __('من') }}</label><input class="input mono" type="time" name="start_time" value="{{ old('start_time', $shift?->start_time ? substr((string) $shift->start_time, 0, 5) : '08:00') }}" required></div>
    <div class="field"><label>{{ __('إلى') }}</label><input class="input mono" type="time" name="end_time" value="{{ old('end_time', $shift?->end_time ? substr((string) $shift->end_time, 0, 5) : '16:00') }}" required></div>
  </div>
  <div class="row between mt-16">
    <button class="btn btn-primary" type="submit">{{ $shift ? __('حفظ التعديلات') : __('إضافة النوع') }}</button>
    <a class="btn btn-ghost" href="{{ $shift ? route('admin.schedules.show', $shift->work_schedule_id) : route('admin.schedules.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
