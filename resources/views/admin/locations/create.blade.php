@extends('admin.layout')
@section('title', __('موقع عمل جديد'))
@section('crumb', __('مواقع العمل / إضافة'))
@section('page', 'locations')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('إضافة موقع عمل') }}</h1><p class="page-desc">{{ __('الإحداثيات ونطاق السماح تُستخدم في احتساب المسافة على الخادم.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.locations.index') }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    @include('admin.locations._form', ['location' => null])
  </div></div>
@endsection
