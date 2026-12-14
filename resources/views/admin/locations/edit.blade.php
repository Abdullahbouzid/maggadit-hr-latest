@extends('admin.layout')
@section('title', __('تعديل موقع'))
@section('crumb', __('مواقع العمل / تعديل'))
@section('page', 'locations')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('تعديل:') }} {{ $location->name_ar }}</h1><p class="page-desc mono">{{ $location->code }}</p></div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.locations.show', $location) }}">{{ __('عرض الموقع') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.locations.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    @include('admin.locations._form', ['location' => $location])
  </div></div>
@endsection
