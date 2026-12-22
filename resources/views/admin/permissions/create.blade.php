@extends('admin.layout')
@section('title', __('إذن جديد'))
@section('crumb', __('الأذونات / إضافة'))
@section('page', 'permissions')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('إضافة إذن') }}</h1><p class="page-desc">{{ __('يُحتسب الإذن المعتمد ضمن دقائق العمل ولا يُخصم من التأخير أو الخروج المبكر.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.permissions.index') }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:960px"><div class="card-body">
    @include('admin.permissions._form')
  </div></div>
@endsection
