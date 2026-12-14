@extends('admin.layout')
@section('title', __('مستخدم جديد'))
@section('crumb', __('المستخدمون / إضافة'))
@section('page', 'roles')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('إضافة مستخدم') }}</h1><p class="page-desc">{{ __('أنشئ حساباً واربطه بموظف وأسند إليه الأدوار المناسبة.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.users.index') }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:1000px"><div class="card-body">
    @include('admin.users._form', ['user' => null])
  </div></div>
@endsection
