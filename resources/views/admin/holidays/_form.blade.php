@php($holiday = $holiday ?? null)
<form method="POST" action="{{ $holiday ? route('admin.holidays.update', $holiday) : route('admin.holidays.store') }}">
  @csrf
  @if ($holiday) @method('PUT') @endif
  <div class="form-grid three">
    <div class="field"><label>{{ __('الاسم بالعربية') }}</label><input class="input" name="name_ar" value="{{ old('name_ar', $holiday?->name_ar) }}" required></div>
    <div class="field"><label>{{ __('الاسم بالإنجليزية') }}</label><input class="input" name="name_en" value="{{ old('name_en', $holiday?->name_en) }}"></div>
    <div class="field">
      <label>{{ __('النوع') }}</label>
      <select class="select" name="type" required>
        @foreach (['public' => __('رسمية'), 'religious' => __('دينية'), 'national' => __('وطنية'), 'company' => __('الشركة')] as $value => $label)
          <option value="{{ $value }}" @selected(old('type', $holiday?->type) === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field"><label>{{ __('من تاريخ') }}</label><input class="input mono" type="date" name="start_date" value="{{ old('start_date', $holiday?->start_date?->toDateString()) }}" required></div>
    <div class="field"><label>{{ __('إلى تاريخ') }}</label><input class="input mono" type="date" name="end_date" value="{{ old('end_date', $holiday?->end_date?->toDateString()) }}" required></div>
    <div class="field"><label>{{ __('ملاحظات') }}</label><input class="input" name="notes" value="{{ old('notes', $holiday?->notes) }}"></div>
  </div>
  <div class="field mt-8" id="holiday-locations">
    <label>{{ __('المواقع المستهدفة') }}</label>
    <div class="small muted mb-8">{{ __('حدّد موقعاً واحداً أو أكثر. تُهمَل القائمة عند اختيار «تشمل جميع المواقع».') }}</div>
    @php($selectedLocations = old('locations', $holiday?->workLocations->pluck('id')->all() ?? []))
    <div class="loc-tabs">
      @forelse ($locations as $location)
        <label class="loc-tab @if (in_array($location->id, $selectedLocations)) is-checked @endif" data-holiday-loc>
          <input type="checkbox" name="locations[]" value="{{ $location->id }}" @checked(in_array($location->id, $selectedLocations))>
          <span class="loc-tab-mark" aria-hidden="true">
            <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-check"></use></svg>
          </span>
          <span class="loc-tab-name">{{ $location->name_ar }}</span>
          <span class="loc-tab-code mono">{{ $location->code }}</span>
        </label>
      @empty
        <div class="muted small">{{ __('لا توجد مواقع عمل بعد.') }}</div>
      @endforelse
    </div>
  </div>
  <div class="row wrap mt-8" style="gap:18px">
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="applies_to_all_locations" value="1" @checked(old('applies_to_all_locations', $holiday?->applies_to_all_locations ?? true)) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('تشمل جميع المواقع') }}</label>
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="repeats_annually" value="1" @checked(old('repeats_annually', $holiday?->repeats_annually)) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('تتكرر سنوياً') }}</label>
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $holiday?->is_active ?? true)) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('مفعّلة') }}</label>
  </div>
  <script>
    (function () {
      const all = document.querySelector('input[name="applies_to_all_locations"]');
      const wrap = document.getElementById('holiday-locations');
      if (!all || !wrap) return;
      const pills = [...wrap.querySelectorAll('[data-holiday-loc]')];
      const sync = () => {
        const disabled = all.checked;
        wrap.style.opacity = disabled ? '0.45' : '1';
        pills.forEach((pill) => {
          const box = pill.querySelector('input[type=checkbox]');
          box.disabled = disabled;
          pill.classList.toggle('is-checked', box.checked);
        });
      };
      pills.forEach((pill) => pill.querySelector('input').addEventListener('change', sync));
      all.addEventListener('change', sync);
      sync();
    })();
  </script>
  <div class="row mt-16">
    <button class="btn btn-primary" type="submit">{{ $holiday ? __('حفظ التعديلات') : __('إضافة العطلة') }}</button>
    <a class="btn btn-ghost" href="{{ $holiday ? route('admin.holidays.show', $holiday) : route('admin.holidays.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
