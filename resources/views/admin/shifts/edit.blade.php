@extends('admin.layout')
@section('title', __('تعديل نوع دوام'))
@section('crumb', __('جداول الدوام / تعديل نوع'))
@section('page', 'schedules')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('تعديل:') }} {{ $shift->name }}</h1><p class="page-desc">{{ $shift->schedule?->name }}</p></div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.schedules.show', $shift->work_schedule_id) }}">{{ __('عرض الجدول') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.schedules.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>
  <div class="card form-card" style="max-width:920px"><div class="card-body">
    @include('admin.shifts._form', ['shift' => $shift])
    <form method="POST" action="{{ route('admin.shifts.destroy', $shift) }}" data-confirm="{{ __('حذف نوع') }} {{ $shift->name }}{{ __('؟') }}" class="mt-16">
      @csrf @method('DELETE')
      <button class="btn btn-outline" type="submit">{{ __('حذف النوع') }}</button>
    </form>
  </div></div>
@endsection
