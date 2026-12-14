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
  <div class="field mt-8">
    <label>{{ __('المواقع المستهدفة (تُهمَل عند اختيار «كل المواقع»)') }}</label>
    <select class="select" name="locations[]" multiple size="4">
      @foreach ($locations as $location)
        <option value="{{ $location->id }}" @selected(in_array($location->id, old('locations', $holiday?->workLocations->pluck('id')->all() ?? [])))>{{ $location->name_ar }}</option>
      @endforeach
    </select>
  </div>
  <div class="row wrap mt-8" style="gap:18px">
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="applies_to_all_locations" value="1" @checked(old('applies_to_all_locations', $holiday?->applies_to_all_locations ?? true)) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('تشمل جميع المواقع') }}</label>
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="repeats_annually" value="1" @checked(old('repeats_annually', $holiday?->repeats_annually)) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('تتكرر سنوياً') }}</label>
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $holiday?->is_active ?? true)) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('مفعّلة') }}</label>
  </div>
  <div class="row mt-16">
    <button class="btn btn-primary" type="submit">{{ $holiday ? __('حفظ التعديلات') : __('إضافة العطلة') }}</button>
    <a class="btn btn-ghost" href="{{ $holiday ? route('admin.holidays.show', $holiday) : route('admin.holidays.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
