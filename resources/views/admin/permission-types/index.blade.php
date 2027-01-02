@extends('admin.layout')
@section('title', __('أنواع الأذونات'))
@section('crumb', __('أنواع الأذونات'))
@section('page', 'permission-types')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('أنواع الأذونات') }}</h1>
      <p class="page-desc">{{ $types->count() }} {{ __('أنواع · حد أقصى للدقائق والطلب والحد الشهري لكل نوع') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="{{ route('admin.permissions.index') }}">{{ __('الأذونات') }}</a>
      <a class="btn btn-primary" href="{{ route('admin.permission-types.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('نوع جديد') }}
      </a>
    </div>
  </div>

  <div class="card">
    @can('permission-types.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-permission-types',
        'action' => route('admin.permission-types.bulk-destroy'),
        'selectedLabel' => __('نوع إذن محدد'),
        'confirm' => __('حذف أنواع الأذونات المحددة؟ سيتم تخطي الأنواع التي لها طلبات.'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            @can('permission-types.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-permission-types'])@endcan
            <th>{{ __('النوع') }}</th>
            <th>{{ __('الرمز') }}</th>
            <th>{{ __('التصنيف') }}</th>
            <th>{{ __('أقصى دقائق/طلب') }}</th>
            <th>{{ __('الحد الشهري') }}</th>
            <th>{{ __('موافقة') }}</th>
            <th>{{ __('مرفق') }}</th>
            <th>{{ __('مفعّل') }}</th>
            <th>{{ __('إجراءات') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($types as $type)
            <tr>
              @can('permission-types.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-permission-types', 'id' => $type->id, 'label' => $type->name_ar])@endcan
              <td><b><a href="{{ route('admin.permission-types.show', $type) }}">{{ $type->name_ar }}</a></b><div class="sub">{{ $type->name_en }}</div></td>
              <td class="mono small">{{ $type->code }}</td>
              <td class="small">{{ $type->categoryLabel() }}</td>
              <td class="num">{{ $type->max_minutes_per_request ?? '—' }}</td>
              <td class="num">{{ $type->max_per_month ?? '—' }}</td>
              <td class="small">{{ $type->requires_approval ? __('نعم') : __('لا') }}</td>
              <td class="small">{{ $type->requires_document ? __('نعم') : __('لا') }}</td>
              <td class="small">{{ $type->is_active ? __('نعم') : __('لا') }}</td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.permission-types.show', $type) }}">{{ __('عرض') }}</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.permission-types.edit', $type) }}">{{ __('تعديل') }}</a>
                @can('permission-types.delete')
                  @include('admin.partials.delete-form', [
                    'action' => route('admin.permission-types.destroy', $type),
                    'confirm' => __('حذف نوع الإذن').' '.$type->name_ar.'؟',
                  ])
                @endcan
              </div></td>
            </tr>
          @empty
            <tr><td colspan="10" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد أنواع أذونات.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
