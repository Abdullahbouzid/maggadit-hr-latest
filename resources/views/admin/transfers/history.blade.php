@extends('admin.layout')

@section('title', __('سجل التنقلات'))
@section('crumb', __('سجل التنقلات'))
@section('page', 'transfers')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('سجل التنقلات') }}</h1>
      <p class="page-desc">{{ $transfers->total() }} {{ __('تنقل مسجّل · يُحفظ سجل كل نقل مع الموقع السابق والجديد والسبب') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.employees.index') }}">{{ __('الموظفون') }}</a>
      <a class="btn btn-outline" href="{{ route('admin.transfers.locations') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-map-pin"></use></svg> {{ __('مواقع متعددة') }}
      </a>
      <a class="btn btn-primary" href="{{ route('admin.transfers.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('نقل موظف') }}
      </a>
    </div>
  </div>

  <div class="card">
    @can('employees.transfer')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-transfers',
        'action' => route('admin.transfers.bulk-destroy'),
        'selectedLabel' => __('سجل نقل محدد'),
        'confirm' => __('حذف سجلات النقل المحددة؟ سيتم تخطي أي سجل ليس آخر نقل للموظف.'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>@can('employees.transfer')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-transfers'])@endcan<th>{{ __('الموظف') }}</th><th>{{ __('من موقع') }}</th><th>{{ __('إلى موقع') }}</th><th>{{ __('تاريخ النقل') }}</th><th>{{ __('السبب') }}</th><th></th></tr>
        </thead>
        <tbody>
          @forelse ($transfers as $transfer)
            <tr>
              @can('employees.transfer')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-transfers', 'id' => $transfer->id, 'label' => $transfer->employee?->full_name_ar])@endcan
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($transfer->employee?->full_name_ar ?? __('م'), 0, 1) }}</span>
                  <div>
                    <div class="p-name">{{ $transfer->employee?->full_name_ar }}</div>
                    <div class="p-meta mono">{{ $transfer->employee?->employee_number }}</div>
                  </div>
                </div>
              </td>
              <td class="small">{{ $transfer->fromLocation?->name_ar ?? '—' }}</td>
              <td class="small"><b>{{ $transfer->toLocation?->name_ar ?? '—' }}</b></td>
              <td class="num small">{{ $transfer->transferred_at?->format('Y-m-d') }}</td>
              <td class="small">{{ $transfer->reason ?? '—' }}</td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.transfers.show', $transfer) }}">{{ __('عرض') }}</a>
                @can('employees.transfer')
                  @include('admin.partials.delete-form', [
                    'action' => route('admin.transfers.destroy', $transfer),
                    'confirm' => __('حذف سجل نقل الموظف').' '.$transfer->employee?->full_name_ar.'؟ سيتم إرجاع موقعه السابق.',
                  ])
                @endcan
              </div></td>
            </tr>
          @empty
            <tr><td colspan="7" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد تنقلات مسجّلة.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $transfers])
  </div>
@endsection
