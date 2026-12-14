@extends('admin.layout')
@section('title', __('مسمى وظيفي'))
@section('crumb', __('المسميات / عرض'))
@section('page', 'departments')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ $position->title_ar }}</h1><p class="page-desc mono">{{ $position->code }} · {{ $position->department?->name_ar ?? __('بدون قسم') }}</p></div>
    <div class="page-actions">
      <a class="btn btn-primary" href="{{ route('admin.job-positions.edit', $position) }}">{{ __('تعديل') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.job-positions.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><div class="card-title">{{ __('الموظفون في هذا المسمى (') }}{{ $employees->count() }})</div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('الموقع') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($employees as $employee)
            <tr>
              <td><div class="person"><span class="avatar">{{ mb_substr($employee->full_name_ar, 0, 1) }}</span><div><div class="p-name">{{ $employee->full_name_ar }}</div><div class="p-meta mono">{{ $employee->employee_number }}</div></div></div></td>
              <td class="small">{{ $employee->workLocation?->name_ar ?? '—' }}</td>
              <td class="small">{{ $employee->status->getLabel() }}</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.employees.show', $employee) }}">{{ __('عرض') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="4" class="muted" style="text-align:center;padding:24px">{{ __('لا يوجد موظفون بهذا المسمى.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
