@extends('admin.layout')

@section('title', __('مواقع العمل'))
@section('crumb', __('مواقع العمل'))
@section('page', 'locations')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('مواقع العمل والفروع') }}</h1>
      <p class="page-desc">{{ $locations->count() }} {{ __('مواقع · النطاق الجغرافي يُطبَّق على الخادم عند تسجيل الحضور') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-primary" href="{{ route('admin.locations.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('موقع جديد') }}
      </a>
    </div>
  </div>

  @include('admin.partials.locations-map-live', ['locations' => $locations, 'mapHeight' => 380, 'showManageLink' => false])

  <div class="card mb-16">
    @can('work-locations.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-locations',
        'action' => route('admin.locations.bulk-destroy'),
        'selectedLabel' => __('موقع محدد'),
        'confirm' => __('حذف مواقع العمل المحددة؟ سيتم تخطي المواقع المرتبطة بموظفين.'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>@can('work-locations.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-locations'])@endcan<th>{{ __('الموقع') }}</th><th>{{ __('المدينة') }}</th><th>{{ __('العنوان') }}</th><th>{{ __('الإحداثيات') }}</th><th>{{ __('النطاق') }}</th><th>{{ __('المدير') }}</th><th>{{ __('الموظفون') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('إجراءات') }}</th></tr>
        </thead>
        <tbody>
          @forelse ($locations as $location)
            <tr>
              @can('work-locations.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-locations', 'id' => $location->id, 'label' => $location->name_ar])@endcan
              <td><b><a href="{{ route('admin.locations.show', $location) }}">{{ $location->name_ar }}</a></b><div class="sub mono">{{ $location->code }}</div></td>
              <td class="small">{{ $location->city ?? '—' }}</td>
              <td class="small">{{ $location->address ?? '—' }}</td>
              <td class="small mono">{{ number_format((float) $location->latitude, 5) }}, {{ number_format((float) $location->longitude, 5) }}</td>
              <td class="num">
                {{ $location->geofence_radius_m }} {{ __('م') }}
                @if ($location->accuracySlackMeters() > 0)
                  <div class="sub mono">+{{ (int) round($location->accuracySlackMeters()) }} {{ __('م هامش دقة') }}</div>
                @endif
              </td>
              <td class="small">{{ $location->manager?->full_name_ar ?? '—' }}</td>
              <td class="num">{{ $location->employees_count }}</td>
              <td><span class="badge {{ $location->is_active ? 'b-success' : 'b-neutral' }}">{{ $location->is_active ? __('مفعّل') : __('موقوف') }}</span></td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.locations.show', $location) }}">{{ __('عرض') }}</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.locations.edit', $location) }}">{{ __('تعديل') }}</a>
                @can('work-locations.delete')
                  @include('admin.partials.delete-form', [
                    'action' => route('admin.locations.destroy', $location),
                    'confirm' => __('حذف موقع العمل').' '.$location->name_ar.'؟',
                  ])
                @endcan
              </div></td>
            </tr>
          @empty
            <tr><td colspan="10" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد مواقع عمل.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

@endsection
