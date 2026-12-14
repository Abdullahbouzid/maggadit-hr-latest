@extends('admin.layout')
@section('title', __('قسم جديد'))
@section('crumb', __('الأقسام / إضافة'))
@section('page', 'departments')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('إضافة قسم جديد') }}</h1><p class="page-desc">{{ __('يظهر القسم في الهيكل التنظيمي مباشرة بعد الحفظ.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.departments.index') }}">{{ __('رجوع للهيكل') }}</a></div>
  </div>
  <div class="card form-card" style="max-width:900px"><div class="card-body">
    @include('admin.departments._form', ['department' => null])
  </div></div>
@endsection
