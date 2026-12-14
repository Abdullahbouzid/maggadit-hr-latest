@extends('admin.layout')
@section('title', __('نوع إجازة جديد'))
@section('crumb', __('أنواع الإجازات / إضافة'))
@section('page', 'leave-types')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('إضافة نوع إجازة') }}</h1><p class="page-desc">{{ __('الإعدادات تُطبَّق على حساب الأيام والترحيل والاعتماد.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.leave-types.index') }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    @include('admin.leave-types._form', ['leaveType' => null])
  </div></div>
@endsection
