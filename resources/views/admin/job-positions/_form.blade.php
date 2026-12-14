@php($position = $position ?? null)
<form method="POST" action="{{ $position ? route('admin.job-positions.update', $position) : route('admin.job-positions.store') }}">
  @csrf
  @if ($position) @method('PUT') @endif
  <div class="form-grid two">
    <div class="field"><label>{{ __('المسمى (عربي)') }}</label><input class="input" name="title_ar" value="{{ old('title_ar', $position?->title_ar) }}" required></div>
    <div class="field"><label>{{ __('المسمى بالإنجليزية') }}</label><input class="input" name="title_en" value="{{ old('title_en', $position?->title_en) }}"></div>
    <div class="field"><label>{{ __('الرمز') }}</label><input class="input mono" name="code" value="{{ old('code', $position?->code) }}" placeholder="PRD-SUP" required></div>
    <div class="field">
      <label>{{ __('القسم') }}</label>
      <select class="select" name="department_id" required>
        <option value="">{{ __('اختر القسم') }}</option>
        @foreach ($departments as $option)
          <option value="{{ $option->id }}" @selected((int) old('department_id', $position?->department_id ?? request('department')) === $option->id)>{{ $option->name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('الحالة') }}</label>
      <label class="row" style="gap:8px;align-items:center;height:42px">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $position?->is_active ?? true))> {{ __('مفعّل') }}
      </label>
    </div>
  </div>
  <div class="row between mt-16">
    <button class="btn btn-primary" type="submit">{{ $position ? __('حفظ التعديلات') : __('إضافة المسمى') }}</button>
    <a class="btn btn-ghost" href="{{ $position ? route('admin.job-positions.show', $position) : route('admin.job-positions.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
