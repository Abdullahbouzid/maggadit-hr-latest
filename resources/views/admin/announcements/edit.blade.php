@extends('admin.layout')
@section('title', __('تعديل إعلان'))
@section('crumb', __('الإعلانات / تعديل'))
@section('page', 'announcements')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('تعديل الإعلان') }}</h1>
      <p class="page-desc">{{ $announcement->title }}</p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.announcements.show', $announcement) }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:980px"><div class="card-body">
    @include('admin.announcements._form', ['announcement' => $announcement])
  </div></div>
@endsection
