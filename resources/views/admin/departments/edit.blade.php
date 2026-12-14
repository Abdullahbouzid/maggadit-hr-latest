@extends('admin.layout')
@section('title', __('تعديل قسم'))
@section('crumb', __('الأقسام / تعديل'))
@section('page', 'departments')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('تعديل:') }} {{ $department->name_ar }}</h1><p class="page-desc mono">{{ $department->code }}</p></div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.departments.show', $department) }}">{{ __('عرض القسم') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.departments.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>
  <div class="card form-card" style="max-width:900px"><div class="card-body">
    @include('admin.departments._form', ['department' => $department])
    <form id="delete-department" method="POST" action="{{ route('admin.departments.destroy', $department) }}" data-confirm="{{ __('حذف القسم') }} {{ $department->name_ar }}{{ __('؟') }}">
      @csrf @method('DELETE')
      <button class="btn btn-outline mt-16" type="submit">{{ __('حذف القسم') }}</button>
    </form>
  </div></div>
@endsection
