@php($department = $department ?? null)
<form method="POST" action="{{ $department ? route('admin.departments.update', $department) : route('admin.departments.store') }}">
  @csrf
  @if ($department) @method('PUT') @endif
  <div class="form-grid two">
    <div class="field"><label>{{ __('اسم القسم (عربي)') }}</label><input class="input" name="name_ar" value="{{ old('name_ar', $department?->name_ar) }}" required></div>
    <div class="field"><label>{{ __('الاسم بالإنجليزية') }}</label><input class="input" name="name_en" value="{{ old('name_en', $department?->name_en) }}"></div>
    <div class="field"><label>{{ __('رمز القسم') }}</label><input class="input mono" name="code" value="{{ old('code', $department?->code) }}" placeholder="HR" required></div>
    <div class="field">
      <label>{{ __('القسم الأعلى') }}</label>
      <select class="select" name="parent_id">
        <option value="">{{ __('بدون (قسم رئيسي)') }}</option>
        @foreach ($departments as $option)
          <option value="{{ $option->id }}" @selected((int) old('parent_id', $department?->parent_id) === $option->id)>{{ $option->name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('مدير القسم') }}</label>
      <select class="select" name="manager_id">
        <option value="">{{ __('بدون') }}</option>
        @foreach ($managers as $manager)
          <option value="{{ $manager->id }}" @selected((int) old('manager_id', $department?->manager_id) === $manager->id)>{{ $manager->full_name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('الحالة') }}</label>
      <label class="row" style="gap:8px;align-items:center;height:42px">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $department?->is_active ?? true))> {{ __('مفعّل') }}
      </label>
    </div>
  </div>
  <div class="row between mt-16">
    <button class="btn btn-primary" type="submit">{{ $department ? __('حفظ التعديلات') : __('إضافة القسم') }}</button>
    <a class="btn btn-ghost" href="{{ $department ? route('admin.departments.show', $department) : route('admin.departments.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
