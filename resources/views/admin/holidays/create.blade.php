@extends('admin.layout')
@section('title', __('عطلة رسمية جديدة'))
@section('crumb', __('العطلات الرسمية / إضافة'))
@section('page', 'holidays')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('إضافة عطلة رسمية') }}</h1><p class="page-desc">{{ __('يمكن ربط العطلة بمواقع محددة أو تطبيقها على كل المواقع.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.holidays.index') }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    @include('admin.holidays._form', ['holiday' => null])
  </div></div>
@endsection
