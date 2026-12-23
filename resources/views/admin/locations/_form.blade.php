@php($location = $location ?? null)
<form method="POST" action="{{ $location ? route('admin.locations.update', $location) : route('admin.locations.store') }}">
  @csrf
  @if ($location) @method('PUT') @endif
  <div class="form-grid three">
    <div class="field"><label>{{ __('الاسم بالعربية') }}</label><input class="input" name="name_ar" value="{{ old('name_ar', $location?->name_ar) }}" required></div>
    <div class="field"><label>{{ __('الاسم بالإنجليزية') }}</label><input class="input" name="name_en" value="{{ old('name_en', $location?->name_en) }}"></div>
    <div class="field"><label>{{ __('رمز الموقع') }}</label><input class="input mono" name="code" value="{{ old('code', $location?->code) }}" required></div>
    <div class="field"><label>{{ __('المدينة') }}</label><input class="input" name="city" value="{{ old('city', $location?->city) }}"></div>
    <div class="field"><label>{{ __('العنوان') }}</label><input class="input" name="address" value="{{ old('address', $location?->address) }}"></div>
    <div class="field">
      <label>{{ __('مدير الموقع') }}</label>
      <select class="select" name="manager_id">
        <option value="">{{ __('بدون') }}</option>
        @foreach ($managers as $manager)
          <option value="{{ $manager->id }}" @selected(old('manager_id', $location?->manager_id) == $manager->id)>{{ $manager->full_name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field"><label>{{ __('خط العرض') }}</label><input class="input mono" type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $location?->latitude) }}" required></div>
    <div class="field"><label>{{ __('خط الطول') }}</label><input class="input mono" type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $location?->longitude) }}" required></div>
    <div class="field">
      <label>{{ __('المسافة المسموحة حول المركز (متر)') }}</label>
      <input class="input mono" type="number" min="1" max="5000" name="geofence_radius_m" value="{{ old('geofence_radius_m', $location?->geofence_radius_m ?? 100) }}">
      <div class="small muted" style="margin-top:4px">{{ __('يُستخدم في الوضع المركزي، ويُحسب تلقائياً في وضع المضلع. يمكن اعتماد المركز فقط بمسافة ٢ أو ٤ أمتار.') }}</div>
    </div>
    <div class="field">
      <label>{{ __('هامش الأمان الداخلي للمضلع (متر) — للمضلع فقط') }}</label>
      <input class="input mono" type="number" min="0" max="200" name="geofence_inset_m" value="{{ old('geofence_inset_m', $location?->geofence_inset_m ?? config('hr.attendance.default_polygon_inset_m', 15)) }}">
      <div class="small muted" style="margin-top:4px">{{ __('يُقلَّص المضلع المرسوم بهذا الهامش من الداخل، ولا تُقبل البصمة إلا داخل المساحة الداخلية.') }}</div>
    </div>
  </div>
  <div class="field mt-8"><label>{{ __('ملاحظات') }}</label><input class="input" name="notes" value="{{ old('notes', $location?->notes) }}"></div>
  <div class="row wrap mt-8" style="gap:18px">
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $location?->is_active ?? true)) style="accent-color:var(--brand-500);width:16px;height:16px"> {{ __('مفعّل') }}</label>
  </div>
  @include('admin.partials.location-picker')
  <div class="row mt-16">
    <button class="btn btn-primary" type="submit">{{ $location ? __('حفظ التعديلات') : __('إضافة الموقع') }}</button>
    <a class="btn btn-ghost" href="{{ $location ? route('admin.locations.show', $location) : route('admin.locations.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
