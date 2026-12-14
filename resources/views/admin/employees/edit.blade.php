@extends('admin.layout')

@section('title', __('تعديل موظف'))
@section('crumb', __('الموظفون / تعديل'))
@section('page', 'employees')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('تعديل:') }} {{ $employee->full_name_ar }}</h1>
      <p class="page-desc mono">{{ $employee->employee_number }} · {{ $employee->jobPosition?->title_ar ?? __('بدون مسمى') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.employees.show', $employee) }}">{{ __('عرض الملف') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.employees.index') }}">{{ __('رجوع للقائمة') }}</a>
    </div>
  </div>

  <div class="card" style="max-width:1100px">
    <div class="card-body">
      @include('admin.employees._form', ['employee' => $employee])
    </div>
  </div>
@endsection
