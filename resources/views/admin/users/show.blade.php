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
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الأدوار') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $user->roles->pluck('name')->join(__('، ')) ?: '—' }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الحالة') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $user->is_active ? __('مفعّل') : __('موقوف') }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('آخر دخول') }}</div><div class="stat-value mono" style="font-size:13px;margin-top:6px">{{ $user->last_login_at?->format('Y-m-d H:i') ?? '—' }}</div></div></div></div>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">{{ __('الصلاحيات الفعلية (') }}{{ $permissions->count() }})</div></div>
    <div class="card-body">
      <div class="row wrap" style="gap:8px">
        @forelse ($permissions as $permission)
          <span class="badge b-neutral">{{ $permission }}</span>
        @empty
          <span class="muted">{{ __('لا توجد صلاحيات.') }}</span>
        @endforelse
      </div>
    </div>
  </div>
@endsection
