@extends('admin.layout')
@section('title', __('تعديل مسمى'))
@section('crumb', __('المسميات / تعديل'))
@section('page', 'departments')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('تعديل:') }} {{ $position->title_ar }}</h1><p class="page-desc mono">{{ $position->code }}</p></div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.job-positions.show', $position) }}">{{ __('عرض') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.job-positions.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>
  <div class="card form-card" style="max-width:900px"><div class="card-body">
    @include('admin.job-positions._form', ['position' => $position])
    <form method="POST" action="{{ route('admin.job-positions.destroy', $position) }}" data-confirm="{{ __('حذف المسمى') }} {{ $position->title_ar }}{{ __('؟') }}" class="mt-16">
      @csrf @method('DELETE')
      <button class="btn btn-outline" type="submit">{{ __('حذف المسمى') }}</button>
    </form>
  </div></div>
@endsection
