@extends('admin.layout')
@section('title', __('موقع عمل'))
@section('crumb', __('مواقع العمل / عرض'))
@section('page', 'locations')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $location->name_ar }}</h1>
      <p class="page-desc mono">{{ $location->code }} · {{ $location->city ?? __('بدون مدينة') }} ·
        @if ($location->hasPolygon())
          {{ __('نطاق مضلع') }} · {{ count($location->polygonPoints()) }} {{ __('رأس') }} · {{ number_format($location->geofenceAreaSqm()) }} {{ __('م²') }}
        @else
          {{ __('نطاق دائري') }} {{ $location->geofence_radius_m }} {{ __('م') }}
        @endif
      </p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.employees.index', ['location' => $location->id]) }}">{{ __('موظفو الموقع') }}</a>
      <a class="btn btn-primary" href="{{ route('admin.locations.edit', $location) }}">{{ __('تعديل') }}</a>
      @can('work-locations.delete')
        @include('admin.partials.delete-form', [
          'action' => route('admin.locations.destroy', $location),
          'confirm' => __('حذف موقع العمل').' '.$location->name_ar.'؟',
          'buttonClass' => 'btn btn-outline is-danger',
        ])
      @endcan
      <a class="btn btn-ghost" href="{{ route('admin.locations.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الموظفون') }}</div><div class="stat-value" style="font-size:22px">{{ $location->employees_count }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div>
      <div class="stat-label">{{ $location->hasPolygon() ? __('مساحة النطاق') : __('نطاق السماح') }}</div>
      <div class="stat-value" style="font-size:22px">
        @if ($location->hasPolygon())
          {{ number_format($location->geofenceAreaSqm()) }} <small>{{ __('م²') }}</small>
        @else
          {{ $location->geofence_radius_m }} <small>{{ __('م') }}</small>
        @endif
      </div>
    </div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الإحداثيات') }}</div><div class="stat-value mono" style="font-size:13px;margin-top:6px">{{ number_format((float) $location->latitude, 5) }}, {{ number_format((float) $location->longitude, 5) }}</div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label">{{ __('الحالة') }}</div><div class="stat-value" style="font-size:15px;margin-top:6px">{{ $location->is_active ? __('مفعّل') : __('موقوف') }}</div></div></div></div>
  </div>

  @include('admin.partials.locations-map-live', ['locations' => $mapLocations, 'mapHeight' => 320, 'totalEmployees' => $location->employees_count])

  <div class="card mt-16">
    <div class="card-head"><div class="card-title">{{ __('موظفو الموقع') }}</div>
      <div class="right"><span class="badge b-neutral no-dot">{{ $employees->count() }} {{ __('موظف') }}</span></div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('الموظف') }}</th><th>{{ __('القسم') }}</th><th>{{ __('المسمى') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($employees as $employee)
            <tr>
              <td><div class="person"><span class="avatar">{{ mb_substr($employee->full_name_ar, 0, 1) }}</span><div><div class="p-name">{{ $employee->full_name_ar }}</div><div class="p-meta mono">{{ $employee->employee_number }}</div></div></div></td>
              <td class="small">{{ $employee->department?->name_ar ?? '—' }}</td>
              <td class="small">{{ $employee->jobPosition?->title_ar ?? '—' }}</td>
              <td class="small">{{ $employee->status->getLabel() }}</td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.employees.show', $employee) }}">{{ __('عرض') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">{{ __('لا يوجد موظفون بهذا الموقع.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
