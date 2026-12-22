@extends('admin.layout')
@section('title', __('تعديل نوع الإذن'))
@section('crumb', __('أنواع الأذونات / تعديل'))
@section('page', 'permission-types')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('تعديل نوع الإذن') }}</h1><p class="page-desc">{{ $type->name_ar }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.permission-types.show', $type) }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    @include('admin.permission-types._form', ['type' => $type])
  </div></div>
@endsection
