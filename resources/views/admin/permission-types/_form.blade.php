@php($type = $type ?? null)
<form method="POST" action="{{ $type ? route('admin.permission-types.update', $type) : route('admin.permission-types.store') }}">
  @csrf
  @if ($type) @method('PUT') @endif
  <div class="form-grid three">
    <div class="field"><label>{{ __('الاسم بالعربية') }}</label><input class="input" name="name_ar" value="{{ old('name_ar', $type?->name_ar) }}" required></div>
    <div class="field"><label>{{ __('الاسم بالإنجليزية') }}</label><input class="input" name="name_en" value="{{ old('name_en', $type?->name_en) }}"></div>
    <div class="field"><label>{{ __('الرمز') }}</label><input class="input mono" name="code" value="{{ old('code', $type?->code) }}" required></div>
    <div class="field">
      <label>{{ __('التصنيف') }}</label>
      <select class="select" name="category" required>
        @foreach (\App\Models\AttendancePermissionType::categories() as $value => $label)
          <option value="{{ $value }}" @selected(old('category', $type?->category ?? 'other') === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="field"><label>{{ __('أقصى دقائق للطلب') }}</label><input class="input mono" type="number" min="5" max="1440" name="max_minutes_per_request" value="{{ old('max_minutes_per_request', $type?->max_minutes_per_request) }}"></div>
    <div class="field"><label>{{ __('الحد الشهري (عدد)') }}</label><input class="input mono" type="number" min="1" max="31" name="max_per_month" value="{{ old('max_per_month', $type?->max_per_month) }}"></div>
    <div class="field"><label>{{ __('ترتيب العرض') }}</label><input class="input mono" type="number" min="0" name="sort_order" value="{{ old('sort_order', $type?->sort_order ?? 0) }}"></div>
  </div>
  <div class="row wrap mt-8" style="gap:18px">
    @foreach ([
      'requires_approval' => __('تحتاج موافقة'),
      'requires_document' => __('تحتاج مرفقاً'),
      'counts_as_work' => __('تُحتسب ضمن العمل'),
      'is_active' => __('مفعّل'),
    ] as $flag => $label)
      <label class="small" style="display:flex;gap:6px;align-items:center">
        <input type="checkbox" name="{{ $flag }}" value="1" @checked(old($flag, $type?->{$flag} ?? in_array($flag, ['requires_approval', 'counts_as_work', 'is_active']))) style="accent-color:var(--brand-500);width:16px;height:16px">
        {{ $label }}
      </label>
    @endforeach
  </div>
  <div class="row mt-16">
    <button class="btn btn-primary" type="submit">{{ $type ? __('حفظ التعديلات') : __('إضافة النوع') }}</button>
    <a class="btn btn-ghost" href="{{ $type ? route('admin.permission-types.show', $type) : route('admin.permission-types.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
