@extends('admin.layout')

@section('title', __('مصفوفة الصلاحيات'))
@section('crumb', __('المستخدمون / الأدوار والصلاحيات'))
@section('page', 'roles')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('الأدوار والصلاحيات') }}</h1>
      <p class="page-desc">{{ __('كل صلاحية تتحكم في زر أو واجهة محددة. الأسماء تظهر بالعربية والإنجليزية حسب لغة الواجهة.') }}</p>
    </div>
    <div class="page-actions">
      @can('roles.create')
        <a class="btn btn-primary" href="{{ route('admin.roles.create') }}">{{ __('دور جديد') }}</a>
      @endcan
      <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">{{ __('المستخدمون') }}</a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('الأدوار') }}</div>
        <div class="card-sub">{{ $roles->count() }} {{ __('دور') }}</div>
      </div>
    </div>
    <div class="grid g4" style="padding:16px">
      @foreach ($roles as $role)
        <div class="card" style="box-shadow:none;border:1px solid var(--line)">
          <div class="card-body">
            <div class="row between">
              <b>{{ $roleLabels[$role->name] ?? $role->name }}</b>
              <span class="badge b-info">{{ $role->permissions->count() }} {{ __('صلاحية') }}</span>
            </div>
            <div class="small muted mt-8">{{ $role->users_count }} {{ __('مستخدم') }} · <span class="mono">{{ $role->name }}</span></div>
            <div class="row wrap mt-8" style="gap:6px">
              @can('roles.update')
                @if ($role->name === 'super_admin')
                  <span class="badge b-neutral">{{ __('محمي') }}</span>
                @else
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.roles.edit', $role) }}">{{ __('تعديل الصلاحيات') }}</a>
                @endif
              @endcan
              @can('roles.delete')
                @if ($role->name !== 'super_admin')
                  @if ($role->users_count > 0)
                    <span class="badge b-neutral">{{ __('غير قابل للحذف — مستخدمون') }}</span>
                  @else
                    @include('admin.partials.delete-form', [
                      'action' => route('admin.roles.destroy', $role),
                      'confirm' => __('حذف هذا الدور؟ لا يمكن التراجع.'),
                      'label' => __('حذف'),
                    ])
                  @endif
                @endif
              @endcan
            </div>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('مصفوفة الصلاحيات') }}</div>
        <div class="card-sub">{{ __('✓ تعني أن الدور يملك الصلاحية. الصلاحيات مجمّعة حسب الوحدة.') }}</div>
      </div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th style="min-width:220px">{{ __('الصلاحية') }}</th>
            @foreach ($roles as $role)
              <th style="text-align:center">{{ $roleLabels[$role->name] ?? $role->name }}</th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @foreach ($groups as $group => $permissions)
            <tr>
              <td colspan="{{ $roles->count() + 1 }}" style="background:var(--surface-2,#F8F6FB);font-weight:700">{{ $group }}</td>
            </tr>
            @foreach ($permissions as $permission => $label)
              <tr>
                <td class="small">
                  <div>{{ $label }}</div>
                  <div class="mono muted" style="font-size:10.5px">{{ $permission }}</div>
                </td>
                @foreach ($roles as $role)
                  <td style="text-align:center">
                    @if ($role->permissions->contains('name', $permission))
                      <span class="badge b-success">✓</span>
                    @else
                      <span class="muted">—</span>
                    @endif
                  </td>
                @endforeach
              </tr>
            @endforeach
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endsection
