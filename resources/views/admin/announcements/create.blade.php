@extends('admin.layout')
@section('title', __('إعلان إجازة جديد'))
@section('crumb', __('الإعلانات / إضافة'))
@section('page', 'announcements')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('إعلان إجازة جديد') }}</h1>
      <p class="page-desc">{{ __('يُنشر الإعلان لجميع المستخدمين، ويُسجَّل اليوم كإجازة للموظفين المستهدفين.') }}</p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.announcements.index') }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:980px"><div class="card-body">
    @include('admin.announcements._form', ['announcement' => null])
  </div></div>
@endsection
