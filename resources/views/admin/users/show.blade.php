@extends('admin.layout')
@section('title', __('مستخدم'))
@section('crumb', __('المستخدمون / عرض'))
@section('page', 'roles')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ $user->name }}</h1><p class="page-desc mono">{{ $user->email }}</p></div>
    <div class="page-actions">
      <a class="btn btn-primary" href="{{ route('admin.users.edit', $user) }}">{{ __('تعديل') }}</a>
      @can('users.delete')
        @if ($user->id !== auth()->id())
          @include('admin.partials.delete-form', [
            'action' => route('admin.users.destroy', $user),
            'confirm' => __('حذف المستخدم').' '.$user->name.'؟',
            'buttonClass' => 'btn btn-outline is-danger',
          ])
        @endif
      @endcan
      <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الموظف المرتبط') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $user->employee?->full_name_ar ?? '—' }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الأدوار') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $user->roles->map(fn ($role) => $roleLabels[$role->name] ?? $role->name)->join(__('، ')) ?: '—' }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الحالة') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $user->is_active ? __('مفعّل') : __('موقوف') }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('آخر دخول') }}</div><div class="stat-value mono" style="font-size:13px;margin-top:6px">{{ $user->last_login_at?->format('Y-m-d H:i') ?? '—' }}</div></div></div></div>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('الصلاحيات الفعلية') }} ({{ $permissions->count() }})</div>
        <div class="card-sub">{{ __('محسوبة من الأدوار المسندة لهذا المستخدم.') }}</div>
      </div>
      @can('roles.view')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.roles.index') }}">{{ __('مصفوفة الصلاحيات') }}</a>
      @endcan
    </div>
    <div class="card-body">
      @foreach ($groups as $group => $items)
        @php($owned = collect($items)->keys()->intersect($permissions))
        @if ($owned->isNotEmpty())
          <div class="mb-16">
            <div class="small muted mb-8" style="font-weight:700">{{ $group }}</div>
            <div class="row wrap" style="gap:8px">
              @foreach ($owned as $permission)
                <span class="badge b-success">{{ $items[$permission] }}</span>
              @endforeach
            </div>
          </div>
        @endif
      @endforeach
      @if ($permissions->isEmpty())
        <span class="muted">{{ __('لا توجد صلاحيات.') }}</span>
      @endif
    </div>
  </div>
@endsection
