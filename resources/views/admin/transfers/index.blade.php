@extends('admin.layout')

@section('title', __('مواقع الموظفين'))
@section('crumb', __('مواقع الموظفين'))
@section('page', 'transfers')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('مواقع العمل المتعددة للموظفين') }}</h1>
      <p class="page-desc">{{ $employees->total() }} {{ __('موظف ·') }} {{ $assignedTotal }} {{ __('إسناد موقع · يمكن للموظف البصم من أي موقع مسند له ضمن نطاقه') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.transfers.locations') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-map-pin"></use></svg> {{ __('إسناد المواقع') }}
      </a>
      <a class="btn btn-ghost" href="{{ route('admin.transfers.history') }}">{{ __('سجل التنقلات') }}</a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:14px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="min-width:240px">
          <label>{{ __('بحث') }}</label>
          <input class="input" name="q" value="{{ request('q') }}" placeholder="{{ __('اسم أو رقم وظيفي…') }}">
        </div>
        <div class="field" style="width:240px">
          <label>{{ __('موقع العمل') }}</label>
          <select class="select" name="location">
            <option value="">{{ __('كل المواقع') }}</option>
            @foreach ($locations as $location)
              <option value="{{ $location->id }}" @selected((int) request('location') === $location->id)>{{ $location->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <button class="btn btn-primary" type="submit">{{ __('تصفية') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.transfers.index') }}">{{ __('مسح') }}</a>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>{{ __('الموظف') }}</th>
            <th>{{ __('الموقع الأساسي') }}</th>
            <th>{{ __('المواقع المسندة') }}</th>
            <th style="width:110px">{{ __('مواقع فعّالة') }}</th>
            <th style="width:130px"></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($employees as $employee)
            @php($assigned = $employee->locations->sortByDesc(fn ($l) => (int) $l->pivot->is_primary))
            <tr>
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($employee->full_name_ar, 0, 1) }}</span>
                  <div>
                    <a class="p-name" href="{{ route('admin.employees.show', $employee) }}">{{ $employee->full_name_ar }}</a>
                    <div class="p-meta mono">{{ $employee->employee_number }} · {{ $employee->department?->name_ar ?? __('بدون قسم') }}</div>
                  </div>
                </div>
              </td>
              <td class="small">
                @if ($employee->workLocation)
                  <b>{{ $employee->workLocation->name_ar }}</b>
                  <div class="sub mono">{{ $employee->workLocation->geofence_radius_m }} {{ __('م') }}</div>
                @else
                  <span class="muted">{{ __('غير محدد') }}</span>
                @endif
              </td>
              <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap">
                  @forelse ($assigned as $location)
                    <span class="badge {{ $location->pivot->is_primary ? 'b-success' : 'b-neutral' }}" title="{{ $location->city ?? '' }}">
                      {{ $location->name_ar }} · {{ $location->geofence_radius_m }}{{ __('م') }}
                      @if ($location->pivot->is_primary) · {{ __('أساسي') }} @endif
                      @if ($location->pivot->valid_to) · {{ __('حتى') }} {{ $location->pivot->valid_to }} @endif
                    </span>
                  @empty
                    <span class="muted small">{{ __('لا يوجد إسناد إضافي — الموقع الأساسي فقط') }}</span>
                  @endforelse
                </div>
              </td>
              <td class="num"><b>{{ $allowedCounts[$employee->id] ?? 0 }}</b></td>
              <td>
                <div class="table-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.transfers.locations', ['employee' => $employee->id]) }}">{{ __('إدارة المواقع') }}</a>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:30px">{{ __('لا يوجد موظفون مطابقون.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $employees])
  </div>
@endsection
