@extends('admin.layout')
@section('title', __('رفض طلب إجازة'))
@section('crumb', __('طلبات الإجازات / رفض'))
@section('page', 'leave-requests')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('رفض طلب إجازة') }}</h1>
      <p class="page-desc">{{ $leave->employee?->full_name_ar }} · {{ $leave->leaveType?->name_ar }} · {{ $leave->start_date?->format('Y-m-d') }} — {{ $leave->end_date?->format('Y-m-d') }}</p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.leave-requests.show', $leave) }}">{{ __('رجوع للطلب') }}</a></div>
  </div>
  <div class="card" style="max-width:800px"><div class="card-body">
    <form method="POST" action="{{ route('admin.leave-requests.reject', $leave) }}" data-confirm="{{ __('تأكيد رفض طلب الإجازة؟') }}">
      @csrf
      <div class="field">
        <label>{{ __('سبب الرفض') }}</label>
        <textarea class="input" name="notes" rows="4" required>{{ old('notes') }}</textarea>
      </div>
      <div class="row mt-16">
        <button class="btn btn-outline" type="submit">{{ __('تأكيد الرفض') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.leave-requests.show', $leave) }}">{{ __('إلغاء') }}</a>
      </div>
    </form>
  </div></div>
@endsection
