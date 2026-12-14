@extends('admin.layout')
@section('title', __('نوع دوام جديد'))
@section('crumb', __('جداول الدوام / نوع جديد'))
@section('page', 'schedules')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('إضافة نوع دوام / وردية') }}</h1><p class="page-desc">{{ __('مثال: «صباحي 08:00–16:00» و«مسائي 16:00–00:00» داخل الجدول نفسه.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.schedules.index') }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card form-card" style="max-width:920px"><div class="card-body">
    @include('admin.shifts._form', ['shift' => null])
  </div></div>
@endsection
