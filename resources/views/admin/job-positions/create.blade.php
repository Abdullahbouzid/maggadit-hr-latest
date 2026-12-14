@extends('admin.layout')
@section('title', __('مسمى جديد'))
@section('crumb', __('المسميات / إضافة'))
@section('page', 'departments')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('إضافة مسمى وظيفي') }}</h1><p class="page-desc">{{ __('اربط المسمى بقسم ليظهر في ملفات موظفي القسم.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.job-positions.index') }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card form-card" style="max-width:900px"><div class="card-body">
    @include('admin.job-positions._form', ['position' => null])
  </div></div>
@endsection
