@extends('admin.layout')
@section('title', __('تعديل عطلة'))
@section('crumb', __('العطلات الرسمية / تعديل'))
@section('page', 'holidays')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('تعديل:') }} {{ $holiday->name_ar }}</h1><p class="page-desc mono">{{ $holiday->start_date?->format('Y-m-d') }} — {{ $holiday->end_date?->format('Y-m-d') }}</p></div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.holidays.show', $holiday) }}">{{ __('عرض العطلة') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.holidays.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    @include('admin.holidays._form', ['holiday' => $holiday])
  </div></div>
@endsection
