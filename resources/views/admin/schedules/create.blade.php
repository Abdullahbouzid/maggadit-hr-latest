@extends('admin.layout')
@section('title', __('جدول دوام جديد'))
@section('crumb', __('جداول الدوام / إضافة'))
@section('page', 'schedules')

@push('head')
<style>
  .day-grid th { font-size: 11px; white-space: nowrap; }
  .day-grid td { padding: 6px 8px; vertical-align: middle; }
  .day-grid .input { padding: 6px 8px; font-size: 12px; min-width: 92px; }
  .day-grid tr.is-off td { background: #fafafd; }
  .day-grid tr.is-off .input { opacity: .5; }
  .day-name { font-weight: 700; font-size: 12.5px; white-space: nowrap; }
  .window-legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 11.5px; color: var(--ink-400); margin-top: 8px; }
</style>
@endpush

@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('جدول دوام جديد') }}</h1><p class="page-desc">{{ __('حدّد الأوقات الافتراضية ثم خصّص كل يوم على حدة — يمكن جعل بعض الأيام صباحية وأخرى مسائية.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.schedules.index') }}">{{ __('رجوع للجداول') }}</a></div>
  </div>
  <div class="card"><div class="card-body">
    @include('admin.schedules._form', ['schedule' => null])
  </div></div>
@endsection
