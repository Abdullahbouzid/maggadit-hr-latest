@extends('admin.layout')

@section('title', __('المستخدمون والأدوار'))
@section('crumb', __('المستخدمون والأدوار'))
@section('page', 'roles')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('المستخدمون والأدوار والصلاحيات') }}</h1>
      <p class="page-desc">{{ $users->total() }} {{ __('مستخدم ·') }} {{ $roles->count() }} {{ __('أدوار · صلاحيات دقيقة لكل دور') }}</p>
      <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.roles.index') }}">{{ __('مصفوفة الصلاحيات') }}</a>
      <a class="btn btn-primary" href="{{ route('admin.users.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('مستخدم جديد') }}
      </a>
    </div>
  </div>
  </div>

  <div class="grid g4 mb-16">
    @foreach ($roles as $role)
      <div class="card">
        <div class="card-body">
          <div class="row between">
            <b>{{ $roleLabels[$role->name] ?? $role->name }}</b>
            <span class="badge b-info">{{ $role->permissions_count }} {{ __('صلاحية') }}</span>
          </div>
          <div class="small muted mt-8">{{ $role->users_count }} {{ __('مستخدم') }}</div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">{{ __('المستخدمون') }}</div></div>
    @can('users.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-users',
        'action' => route('admin.users.bulk-destroy'),
        'selectedLabel' => __('مستخدم محدد'),
        'confirm' => __('حذف المستخدمين المحددين؟ لا يمكن التراجع.'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr>@can('users.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-users'])@endcan<th>{{ __('المستخدم') }}</th><th>{{ __('البريد الإلكتروني') }}</th><th>{{ __('الموظف المرتبط') }}</th><th>{{ __('الأدوار') }}</th><th>{{ __('آخر دخول') }}</th><th>{{ __('إجراءات') }}</th></tr></thead>
        <tbody>
          @foreach ($users as $user)
            <tr>
              @can('users.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-users', 'id' => $user->id, 'label' => $user->name])@endcan
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($user->name, 0, 1) }}</span>
                  <div><div class="p-name"><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a></div><div class="p-meta mono">#{{ $user->id }}</div></div>
                </div>
              </td>
              <td class="small mono">{{ $user->email }}</td>
              <td class="small">{{ $user->employee?->full_name_ar ?? '—' }}</td>
              <td>
                @foreach ($user->roles as $role)
                  <span class="badge b-neutral">{{ $roleLabels[$role->name] ?? $role->name }}</span>
                @endforeach
              </td>
              <td class="num small">{{ $user->last_login_at ?? '—' }}</td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.users.show', $user) }}">{{ __('عرض') }}</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.users.edit', $user) }}">{{ __('تعديل') }}</a>
                @can('users.delete')
                  @if ($user->id !== auth()->id())
                    @include('admin.partials.delete-form', [
                      'action' => route('admin.users.destroy', $user),
                      'confirm' => __('حذف المستخدم').' '.$user->name.'؟',
                    ])
                  @endif
                @endcan
              </div></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $users])
  </div>
@endsection
