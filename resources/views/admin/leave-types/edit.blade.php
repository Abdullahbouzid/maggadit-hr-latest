@extends('admin.layout')
@section('title', __('تعديل نوع إجازة'))
@section('crumb', __('أنواع الإجازات / تعديل'))
@section('page', 'leave-types')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('تعديل:') }} {{ $leaveType->name_ar }}</h1><p class="page-desc mono">{{ $leaveType->code }}</p></div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.leave-types.show', $leaveType) }}">{{ __('عرض النوع') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.leave-types.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    @include('admin.leave-types._form', ['leaveType' => $leaveType])
  </div></div>
@endsection
