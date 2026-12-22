@extends('admin.layout')
@section('title', __('نوع الإذن'))
@section('crumb', __('أنواع الأذونات / تفاصيل'))
@section('page', 'permission-types')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ $type->name_ar }}</h1><p class="page-desc">{{ $type->name_en }} · {{ $type->code }}</p></div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="{{ route('admin.permission-types.index') }}">{{ __('رجوع') }}</a>
      <a class="btn btn-outline" href="{{ route('admin.permission-types.edit', $type) }}">{{ __('تعديل') }}</a>
    </div>
  </div>

  <div class="grid g3 mb-16">
    <div class="card"><div class="card-body">
      <div class="small muted">{{ __('التصنيف') }}</div>
      <div>{{ $type->categoryLabel() }}</div>
      <div class="small muted mt-16">{{ __('أقصى دقائق للطلب') }}</div>
      <div>{{ $type->max_minutes_per_request ?? __('بلا حد') }}</div>
      <div class="small muted mt-16">{{ __('الحد الشهري') }}</div>
      <div>{{ $type->max_per_month ?? __('بلا حد') }}</div>
    </div></div>
    <div class="card"><div class="card-body">
      <div class="small muted">{{ __('تحتاج موافقة') }}</div>
      <div>{{ $type->requires_approval ? __('نعم') : __('لا') }}</div>
      <div class="small muted mt-16">{{ __('تحتاج مرفقاً') }}</div>
      <div>{{ $type->requires_document ? __('نعم') : __('لا') }}</div>
      <div class="small muted mt-16">{{ __('مفعّل') }}</div>
      <div>{{ $type->is_active ? __('نعم') : __('لا') }}</div>
    </div></div>
    <div class="card"><div class="card-body">
      <div class="small muted">{{ __('عدد الأذونات') }}</div>
      <div style="font-size:26px;font-weight:800">{{ $type->permissions()->count() }}</div>
      <div class="small muted mt-16">{{ __('معتمدة') }}</div>
      <div>{{ $type->permissions()->approved()->count() }}</div>
    </div></div>
  </div>

  <div class="card">
    <div class="card-head"><div><div class="card-title">{{ __('أحدث الأذونات') }}</div></div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('التاريخ') }}</th><th>{{ __('الفترة') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($requests as $row)
            <tr>
              <td>{{ $row->employee?->full_name_ar }}</td>
              <td class="mono small">{{ $row->work_date->toDateString() }}</td>
              <td class="mono small">{{ $row->windowLabel() }}</td>
              <td>{{ $row->status->getLabel() }}</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.permissions.show', $row) }}">{{ __('عرض') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">{{ __('لا توجد أذونات لهذا النوع.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
