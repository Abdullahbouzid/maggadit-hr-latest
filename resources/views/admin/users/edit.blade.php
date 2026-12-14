@extends('admin.layout')
@section('title', __('تعديل مستخدم'))
@section('crumb', __('المستخدمون / تعديل'))
@section('page', 'roles')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('تعديل:') }} {{ $user->name }}</h1><p class="page-desc mono">{{ $user->email }}</p></div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.users.show', $user) }}">{{ __('عرض المستخدم') }}</a>
      <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>
  <div class="card" style="max-width:1000px"><div class="card-body">
    @include('admin.users._form', ['user' => $user])
  </div></div>
@endsection
