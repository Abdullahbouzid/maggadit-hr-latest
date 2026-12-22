@extends('admin.layout')
@section('title', __('نوع إذن جديد'))
@section('crumb', __('أنواع الأذونات / إضافة'))
@section('page', 'permission-types')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('إضافة نوع إذن') }}</h1><p class="page-desc">{{ __('الحدود تُطبَّق عند تقديم الطلب من لوحة التحكم أو التطبيق.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.permission-types.index') }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    @include('admin.permission-types._form', ['type' => null])
  </div></div>
@endsection
