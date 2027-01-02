@extends('admin.layout')

@section('title', __('تعديل صلاحيات الدور'))
@section('crumb', __('المستخدمون / الأدوار والصلاحيات / تعديل'))
@section('page', 'roles')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $roleLabels[$role->name] ?? $role->name }}</h1>
      <p class="page-desc">{{ __('حدّد الصلاحيات التي يملكها هذا الدور. تُطبَّق التغييرات فوراً على كل مستخدمي الدور.') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="{{ route('admin.roles.index') }}">{{ __('رجوع للمصفوفة') }}</a>
    </div>
  </div>

  @if ($errors->any())
    <div class="note" style="border-color:var(--danger-100);background:var(--danger-50);color:var(--danger-700);margin-bottom:16px">
      <div>{{ $errors->first() }}</div>
    </div>
  @endif

  <form method="POST" action="{{ route('admin.roles.update', $role) }}" data-confirm="{{ __('تحديث صلاحيات هذا الدور؟') }}">
    @csrf
    @method('PUT')

    @foreach ($groups as $group => $permissions)
      <div class="card mb-16">
        <div class="card-head">
          <div class="card-title">{{ $group }}</div>
          <button type="button" class="btn btn-ghost btn-sm" data-toggle-group>{{ __('تحديد / إلغاء الكل') }}</button>
        </div>
        <div class="card-body">
          <div class="form-grid three">
            @foreach ($permissions as $permission => $label)
              <label class="check-row" style="padding:6px 0">
                <input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, old('permissions', $assigned), true))>
                <span>
                  <b style="font-weight:600">{{ $label }}</b>
                  <span class="mono muted" style="display:block;font-size:10.5px">{{ $permission }}</span>
                </span>
              </label>
            @endforeach
          </div>
        </div>
      </div>
    @endforeach

    <div class="row">
      <button class="btn btn-primary" type="submit">{{ __('حفظ الصلاحيات') }}</button>
      <a class="btn btn-ghost" href="{{ route('admin.roles.index') }}">{{ __('إلغاء') }}</a>
    </div>
  </form>

  <script>
    document.querySelectorAll('[data-toggle-group]').forEach((button) => {
      button.addEventListener('click', () => {
        const card = button.closest('.card');
        const boxes = [...card.querySelectorAll('input[type=checkbox]')];
        const allOn = boxes.every((box) => box.checked);
        boxes.forEach((box) => { box.checked = !allOn; });
      });
    });
  </script>
@endsection
