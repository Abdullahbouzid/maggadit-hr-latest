@extends('admin.layout')

@section('title', __('موظف جديد'))
@section('crumb', __('الموظفون / إضافة'))
@section('page', 'employees')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('إضافة موظف جديد') }}</h1>
      <p class="page-desc">{{ __('أدخل البيانات الوظيفية والتنظيمية — يمكن ربط الموظف بجدول دوام أو تركه للجدول الافتراضي.') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="{{ route('admin.employees.index') }}">{{ __('رجوع للقائمة') }}</a>
    </div>
  </div>

  <div class="card" style="max-width:1100px">
    <div class="card-body">
      @include('admin.employees._form', ['employee' => null])
    </div>
  </div>
@endsection
