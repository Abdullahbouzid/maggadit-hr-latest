@extends('admin.layout')
@section('title', __('رفض الإذن'))
@section('crumb', __('الأذونات / رفض'))
@section('page', 'permissions')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('رفض الإذن') }}</h1><p class="page-desc">{{ $permission->employee?->full_name_ar }} · {{ $permission->type?->name_ar }} · {{ $permission->work_date->toDateString() }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.permissions.show', $permission) }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:720px"><div class="card-body">
    <form method="POST" action="{{ route('admin.permissions.reject', $permission) }}" data-confirm="{{ __('تأكيد رفض الإذن؟') }}">
      @csrf
      <div class="field"><label>{{ __('سبب الرفض') }}</label><textarea class="input" name="decision_note" rows="4" required>{{ old('decision_note') }}</textarea></div>
      <div class="row mt-16">
        <button class="btn btn-primary" type="submit">{{ __('تأكيد الرفض') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.permissions.show', $permission) }}">{{ __('إلغاء') }}</a>
      </div>
    </form>
  </div></div>
@endsection
