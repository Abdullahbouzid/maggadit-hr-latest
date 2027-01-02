@extends('admin.layout')

@section('title', __('الأذونات'))
@section('crumb', __('الأذونات'))
@section('page', 'permissions')

@php
  $badge = [
    'pending' => 'b-warning',
    'approved' => 'b-success',
    'rejected' => 'b-danger',
    'cancelled' => 'b-neutral',
  ];
@endphp

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('أذونات التأخير والخروج المبكر') }}</h1>
      <p class="page-desc">{{ $permissions->total() }} {{ __('إذن') }} · {{ __('تُخصم دقائق الإذن المعتمد من التأخير والخروج المبكر في تقرير الحضور.') }}</p>
    </div>
    <div class="page-actions">
      @can('permission-types.view')
        <a class="btn btn-outline" href="{{ route('admin.permission-types.index') }}">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-list"></use></svg> {{ __('أنواع الأذونات') }}
        </a>
      @endcan
      @can('attendance-permissions.create')
        <a class="btn btn-primary" href="{{ route('admin.permissions.create') }}">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('إذن جديد') }}
        </a>
      @endcan
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon amber"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-clock"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('قيد الانتظار') }}</div>
          <div class="stat-value">{{ $stats['pending'] }}</div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon green"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-check-circle"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('معتمدة') }}</div>
          <div class="stat-value">{{ $stats['approved'] }}</div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon blue"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-calendar-check"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('أذونات اليوم') }}</div>
          <div class="stat-value">{{ $stats['today'] }}</div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon purple"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-timer"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('دقائق معتمدة هذا الشهر') }}</div>
          <div class="stat-value">{{ number_format($stats['minutes']) }}</div>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:16px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="width:150px"><label>{{ __('من تاريخ') }}</label><input class="input mono" type="date" name="from" value="{{ $filters['from'] }}"></div>
        <div class="field" style="width:150px"><label>{{ __('إلى تاريخ') }}</label><input class="input mono" type="date" name="to" value="{{ $filters['to'] }}"></div>
        <div class="field" style="width:190px">
          <label>{{ __('النوع') }}</label>
          <select class="select" name="type">
            <option value="">{{ __('كل الأنواع') }}</option>
            @foreach ($types as $type)
              <option value="{{ $type->id }}" @selected($filters['type'] == $type->id)>{{ $type->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:220px">
          <label>{{ __('الموظف') }}</label>
          <select class="select" name="employee">
            <option value="">{{ __('كل الموظفين') }}</option>
            @foreach ($employees as $employee)
              <option value="{{ $employee->id }}" @selected($filters['employee'] == $employee->id)>{{ $employee->full_name_ar }} — {{ $employee->employee_number }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:150px">
          <label>{{ __('الحالة') }}</label>
          <select class="select" name="status">
            <option value="">{{ __('كل الحالات') }}</option>
            @foreach ($statuses as $status)
              <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->getLabel() }}</option>
            @endforeach
          </select>
        </div>
        <button class="btn btn-outline" type="submit">{{ __('تصفية') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.permissions.index') }}">{{ __('إعادة تعيين') }}</a>
      </form>
    </div>
  </div>

  <div class="card">
    @can('attendance-permissions.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-permissions',
        'action' => route('admin.permissions.bulk-destroy'),
        'selectedLabel' => __('إذن محدد'),
        'confirm' => __('حذف الأذونات المحددة؟ لا يمكن التراجع.'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            @can('attendance-permissions.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-permissions'])@endcan
            <th>{{ __('الموظف') }}</th>
            <th>{{ __('النوع') }}</th>
            <th>{{ __('التاريخ') }}</th>
            <th>{{ __('الفترة') }}</th>
            <th>{{ __('المدة') }}</th>
            <th>{{ __('الحالة') }}</th>
            <th>{{ __('اعتُمد بواسطة') }}</th>
            <th>{{ __('إجراءات') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($permissions as $permission)
            <tr>
              @can('attendance-permissions.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-permissions', 'id' => $permission->id, 'label' => $permission->employee?->full_name_ar])@endcan
              <td>
                <b><a href="{{ route('admin.permissions.show', $permission) }}">{{ $permission->employee?->full_name_ar }}</a></b>
                <div class="sub">{{ $permission->employee?->employee_number }} · {{ $permission->employee?->department?->name_ar }}</div>
              </td>
              <td>{{ $permission->type?->name_ar }}<div class="sub">{{ $permission->type?->categoryLabel() }}</div></td>
              <td class="mono small">{{ $permission->work_date->toDateString() }}</td>
              <td class="mono small">{{ $permission->windowLabel() }}</td>
              <td class="num">{{ $permission->minutes }} {{ __('دقيقة') }}</td>
              <td><span class="badge {{ $badge[$permission->status->value] ?? 'b-neutral' }}">{{ $permission->status->getLabel() }}</span></td>
              <td class="small">{{ $permission->decidedBy?->name ?? '—' }}</td>
              <td>
                <div class="table-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.permissions.show', $permission) }}">{{ __('عرض') }}</a>
                  @if ($permission->isPending() && auth()->user()->can('attendance-permissions.approve'))
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.permissions.reject.form', $permission) }}">{{ __('رفض') }}</a>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد أذونات مطابقة.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if ($permissions->hasPages())
    <div class="mt-16">@include('admin.partials.pagination', ['paginator' => $permissions])</div>
  @endif
@endsection
