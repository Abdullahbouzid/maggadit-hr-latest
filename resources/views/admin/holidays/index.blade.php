@extends('admin.layout')

@section('title', __('العطلات الرسمية'))
@section('crumb', __('العطلات الرسمية'))
@section('page', 'holidays')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('العطلات الرسمية') }}</h1>
      <p class="page-desc">{{ $holidays->count() }} {{ __('عطلة مسجّلة · تُستثنى تلقائياً من حساب أيام الإجازة حسب إعدادات النوع') }}</p>
      <div class="page-actions">
      <a class="btn btn-primary" href="{{ route('admin.holidays.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('عطلة جديدة') }}
      </a>
    </div>
  </div>
  </div>

  <div class="card mb-16">
    @can('holidays.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-holidays',
        'action' => route('admin.holidays.bulk-destroy'),
        'selectedLabel' => __('عطلة محددة'),
        'confirm' => __('حذف العطلات الرسمية المحددة؟ لا يمكن التراجع.'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>@can('holidays.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-holidays'])@endcan<th>{{ __('العطلة') }}</th><th>{{ __('النوع') }}</th><th>{{ __('من') }}</th><th>{{ __('إلى') }}</th><th>{{ __('كل المواقع') }}</th><th>{{ __('المواقع') }}</th><th>{{ __('سنوي') }}</th><th>{{ __('مفعّلة') }}</th><th>{{ __('إجراءات') }}</th></tr>
        </thead>
        <tbody>
          @forelse ($holidays as $holiday)
            <tr>
              @can('holidays.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-holidays', 'id' => $holiday->id, 'label' => $holiday->name_ar])@endcan
              <td><b>{{ $holiday->name_ar }}</b><div class="sub">{{ $holiday->name_en }}</div></td>
              <td>
                <span class="badge {{ ['public' => 'b-info', 'religious' => 'b-success', 'national' => 'b-warning', 'company' => 'b-neutral'][$holiday->type] ?? 'b-neutral' }}">
                  {{ ['public' => __('رسمية'), 'religious' => __('دينية'), 'national' => __('وطنية'), 'company' => __('الشركة')][$holiday->type] ?? $holiday->type }}
                </span>
              </td>
              <td class="num">{{ $holiday->start_date?->format('Y-m-d') }}</td>
              <td class="num">{{ $holiday->end_date?->format('Y-m-d') }}</td>
              <td class="small">{{ $holiday->applies_to_all_locations ? __('نعم') : __('لا') }}</td>
              <td class="small">{{ $holiday->workLocations->pluck('name_ar')->join(__('، ')) ?: '—' }}</td>
              <td class="small">{{ $holiday->repeats_annually ? __('نعم') : __('لا') }}</td>
              <td class="small">{{ $holiday->is_active ? __('نعم') : __('لا') }}</td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.holidays.show', $holiday) }}">{{ __('عرض') }}</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.holidays.edit', $holiday) }}">{{ __('تعديل') }}</a>
                @can('holidays.delete')
                  @include('admin.partials.delete-form', [
                    'action' => route('admin.holidays.destroy', $holiday),
                    'confirm' => __('حذف العطلة الرسمية').' '.$holiday->name_ar.'؟',
                  ])
                @endcan
              </div></td>
            </tr>
          @empty
            <tr><td colspan="10" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد عطلات مسجّلة.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

@endsection
