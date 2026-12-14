@extends('admin.layout')
@section('title', __('قسم'))
@section('crumb', __('الأقسام / عرض'))
@section('page', 'departments')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $department->name_ar }}</h1>
      <p class="page-desc mono">{{ $department->code }}@if ($department->parent) · تابع لـ {{ $department->parent->name_ar }}@endif</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.departments.create', ['parent' => $department->id]) }}">{{ __('قسم فرعي') }}</a>
      <a class="btn btn-primary" href="{{ route('admin.departments.edit', $department) }}">{{ __('تعديل') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.departments.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الموظفون') }}</div><div class="stat-value" style="font-size:22px">{{ $employees->count() }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('المسميات الوظيفية') }}</div><div class="stat-value" style="font-size:22px">{{ $positions->count() }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الأقسام الفرعية') }}</div><div class="stat-value" style="font-size:22px">{{ $department->children->count() }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('مدير القسم') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $department->manager?->full_name_ar ?? '—' }}</div></div></div></div>
  </div>

  <div class="card mb-16">
    <div class="card-head"><div class="card-title">{{ __('موظفو القسم') }}</div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('المسمى') }}</th><th>{{ __('الموقع') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($employees as $employee)
            <tr>
              <td><div class="person"><span class="avatar">{{ mb_substr($employee->full_name_ar, 0, 1) }}</span><div><div class="p-name">{{ $employee->full_name_ar }}</div><div class="p-meta mono">{{ $employee->employee_number }}</div></div></div></td>
              <td class="small">{{ $employee->jobPosition?->title_ar ?? '—' }}</td>
              <td class="small">{{ $employee->workLocation?->name_ar ?? '—' }}</td>
              <td class="small">{{ $employee->status->getLabel() }}</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.employees.show', $employee) }}">{{ __('عرض') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">{{ __('لا يوجد موظفون في هذا القسم.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">{{ __('المسميات الوظيفية') }}</div>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.job-positions.create', ['department' => $department->id]) }}">{{ __('مسمى جديد') }}</a>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('المسمى') }}</th><th>{{ __('الموظفون') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($positions as $position)
            <tr>
              <td><b>{{ $position->title_ar }}</b><div class="sub mono">{{ $position->code }}</div></td>
              <td class="num">{{ $position->employees_count }}</td>
              <td><span class="badge {{ $position->is_active ? 'b-success' : 'b-neutral' }}">{{ $position->is_active ? __('نشط') : __('موقوف') }}</span></td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.job-positions.show', $position) }}">{{ __('عرض') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="4" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد مسميات.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
