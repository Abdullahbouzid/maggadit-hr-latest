@php($user = $user ?? null)
<form method="POST" action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}">
  @csrf
  @if ($user) @method('PUT') @endif
  <div class="form-grid three">
    <div class="field"><label>{{ __('الاسم') }}</label><input class="input" name="name" value="{{ old('name', $user?->name) }}" required></div>
    <div class="field"><label>{{ __('البريد الإلكتروني') }}</label><input class="input mono" type="email" name="email" value="{{ old('email', $user?->email) }}" required></div>
    <div class="field">
      <label>{{ __('كلمة المرور') }} {{ $user ? __('(اتركها فارغة للإبقاء)') : '' }}</label>
      <input class="input mono" type="password" name="password" @required(! $user) autocomplete="new-password">
    </div>
    <div class="field">
      <label>{{ __('الموظف المرتبط') }}</label>
      <select class="select" name="employee_id">
        <option value="">{{ __('بدون') }}</option>
        @foreach ($employees as $employee)
          <option value="{{ $employee->id }}" @selected((int) old('employee_id', $user?->employee?->id) === $employee->id)>{{ $employee->employee_number }} — {{ $employee->full_name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('الحالة') }}</label>
      <label class="row" style="gap:8px;align-items:center;height:42px">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user?->is_active ?? true))> {{ __('مفعّل') }}
      </label>
    </div>
  </div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:10px">{{ __('الأدوار') }}</div>
  <div class="row wrap" style="gap:16px">
    @foreach ($roles as $role)
      <label class="small" style="display:flex;gap:6px;align-items:center">
        <input type="checkbox" name="roles[]" value="{{ $role->name }}"
          @checked(in_array($role->name, old('roles', $user?->roles->pluck('name')->all() ?? []), true))
          style="accent-color:var(--brand-500);width:16px;height:16px">
        <span>
          {{ $roleLabels[$role->name] ?? $role->name }}
          <span class="muted" style="font-size:11px">({{ $role->permissions_count ?? $role->permissions->count() }} {{ __('صلاحية') }})</span>
        </span>
      </label>
    @endforeach
  </div>

  <div class="row mt-16">
    <button class="btn btn-primary" type="submit">{{ $user ? __('حفظ التعديلات') : __('إنشاء المستخدم') }}</button>
    <a class="btn btn-ghost" href="{{ $user ? route('admin.users.show', $user) : route('admin.users.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>
