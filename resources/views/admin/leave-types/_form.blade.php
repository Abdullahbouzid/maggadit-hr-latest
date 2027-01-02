@php($leaveType = $leaveType ?? null)
<form method="POST" action="{{ $leaveType ? route('admin.leave-types.update', $leaveType) : route('admin.leave-types.store') }}">
  @csrf
  @if ($leaveType) @method('PUT') @endif
  <div class="form-grid three">
    <div class="field"><label>{{ __('الاسم بالعربية') }}</label><input class="input" name="name_ar" value="{{ old('name_ar', $leaveType?->name_ar) }}" required></div>
    <div class="field"><label>{{ __('الاسم بالإنجليزية') }}</label><input class="input" name="name_en" value="{{ old('name_en', $leaveType?->name_en) }}"></div>
    <div class="field"><label>{{ __('الرمز') }}</label><input class="input mono" name="code" value="{{ old('code', $leaveType?->code) }}" required></div>
    <div class="field"><label>{{ __('الرصيد السنوي (أيام)') }}</label><input class="input mono" type="number" step="0.5" min="0" name="annual_days" value="{{ old('annual_days', $leaveType?->annual_days ?? 0) }}" required></div>
    <div class="field">
      <label>{{ __('طريقة الاستحقاق') }}</label>
      <select class="input" name="accrual_mode">
        <option value="yearly" @selected(old('accrual_mode', $leaveType?->accrual_mode?->value ?? 'yearly') === 'yearly')>{{ __('سنوي — الرصيد كاملاً بداية السنة') }}</option>
        <option value="monthly" @selected(old('accrual_mode', $leaveType?->accrual_mode?->value ?? 'yearly') === 'monthly')>{{ __('شهري — 1/12 من الرصيد كل شهر') }}</option>
      </select>
      <div class="small muted">{{ __('في الوضع الشهري يُضاف 1/12 من الرصيد السنوي في بداية كل شهر، ويبدأ الاحتساب من شهر التعيين.') }}</div>
    </div>
    <div class="field"><label>{{ __('حد الترحيل (أيام)') }}</label><input class="input mono" type="number" step="0.5" min="0" name="max_carry_over_days" value="{{ old('max_carry_over_days', $leaveType?->max_carry_over_days ?? 0) }}"><div class="small muted">{{ __('اتركه 0 أو فارغاً لترحيل كامل الرصيد المتبقي عند التفعيل.') }}</div></div>
    <div class="field"><label>{{ __('ترتيب العرض') }}</label><input class="input mono" type="number" min="0" name="sort_order" value="{{ old('sort_order', $leaveType?->sort_order ?? 0) }}"></div>
  </div>
  <div class="row wrap mt-8" style="gap:18px">
    @foreach ([
      'requires_approval' => __('تحتاج موافقة'),
      'deducts_balance' => __('تخصم من الرصيد'),
      'carry_over' => __('ترحيل الرصيد'),
      'counts_holidays' => __('تحتسب العطلات الرسمية'),
      'counts_weekends' => __('تحتسب أيام الراحة الأسبوعية'),
      'is_paid' => __('مدفوعة الأجر'),
      'is_active' => __('مفعّلة'),
    ] as $flag => $label)
      <label class="small" style="display:flex;gap:6px;align-items:center">
        <input type="checkbox" name="{{ $flag }}" value="1" @checked(old($flag, $leaveType?->{$flag} ?? in_array($flag, ['requires_approval', 'deducts_balance', 'is_paid', 'is_active']))) style="accent-color:var(--brand-500);width:16px;height:16px">
        {{ $label }}
      </label>
    @endforeach
  </div>
  <div class="row mt-16">
    <button class="btn btn-primary" type="submit">{{ $leaveType ? __('حفظ التعديلات') : __('إضافة النوع') }}</button>
    <a class="btn btn-ghost" href="{{ $leaveType ? route('admin.leave-types.show', $leaveType) : route('admin.leave-types.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
