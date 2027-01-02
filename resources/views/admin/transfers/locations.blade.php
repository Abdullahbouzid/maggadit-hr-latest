@extends('admin.layout')

@section('title', __('مواقع العمل المسندة'))
@section('crumb', __('التنقلات / مواقع متعددة'))
@section('page', 'transfers')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('إسناد مواقع عمل متعددة للموظف') }}</h1>
      <p class="page-desc">{{ __('يمكن للموظف البصم من أي موقع مسند له ما دام داخل نطاقه الجغرافي، ويتحقق الخادم من المسافة في كل عملية.') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="{{ route('admin.transfers.index') }}">{{ __('رجوع للتنقلات') }}</a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="min-width:320px">
          <label>{{ __('اختر الموظف') }}</label>
          <select class="select" name="employee" onchange="this.form.submit()">
            <option value="">{{ __('— اختر موظفاً —') }}</option>
            @foreach ($employees as $employee)
              <option value="{{ $employee->id }}" @selected($selected?->id === $employee->id)>
                {{ $employee->employee_number }} — {{ $employee->full_name_ar }} ({{ $allowedCounts[$employee->id] ?? 0 }} {{ __('موقع') }})
              </option>
            @endforeach
          </select>
        </div>
        <noscript><button class="btn btn-primary" type="submit">{{ __('عرض') }}</button></noscript>
      </form>
    </div>
  </div>

  @if ($selected)
    <div class="card mb-16">
      <div class="card-head">
        <div>
          <div class="card-title">{{ $selected->full_name_ar }}</div>
          <div class="card-sub">
            {{ $selected->employee_number }} · {{ $selected->department?->name_ar ?? __('بدون قسم') }} ·
            {{ __('الموقع الأساسي') }}: {{ $selected->workLocation?->name_ar ?? __('غير محدد') }}
          </div>
        </div>
        <div class="right">
          <span class="badge b-neutral no-dot">{{ $allowedCounts[$selected->id] ?? 0 }} {{ __('موقع مسند') }}</span>
        </div>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.transfers.locations.sync', $selected) }}" data-confirm="{{ __('تحديث مواقع العمل المسندة للموظف؟') }}">
          @csrf
          <div class="table-wrap">
            <table class="tbl">
              <thead>
                <tr>
                  <th style="width:56px">{{ __('إسناد') }}</th>
                  <th>{{ __('الموقع') }}</th>
                  <th>{{ __('النطاق') }}</th>
                  <th>{{ __('الموظفون') }}</th>
                  <th style="width:130px">{{ __('أساسي') }}</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($locations as $location)
                  @php($assigned = $selected->locations->firstWhere('id', $location->id))
                  <tr>
                    <td>
                      <input type="checkbox" name="locations[]" value="{{ $location->id }}"
                             @checked(old('locations') ? in_array($location->id, old('locations')) : $assigned !== null)
                             style="accent-color:var(--brand-500);width:17px;height:17px">
                    </td>
                    <td>
                      <b>{{ $location->name_ar }}</b>
                      <div class="sub mono">{{ $location->code }} · {{ $location->city ?? '—' }}</div>
                    </td>
                    <td class="num small">{{ $location->geofence_radius_m }} {{ __('م') }}</td>
                    <td class="num small">{{ $location->employees_count ?? $location->employees()->count() }}</td>
                    <td>
                      <input type="radio" name="primary" value="{{ $location->id }}"
                             @checked((int) old('primary', $selected->work_location_id) === $location->id)
                             style="accent-color:var(--brand-500);width:16px;height:16px">
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="form-grid two mt-16">
            <div class="field"><label>{{ __('صالح من (اختياري)') }}</label><input class="input mono" type="date" name="valid_from" value="{{ old('valid_from', $assigned?->pivot?->valid_from) }}"></div>
            <div class="field"><label>{{ __('صالح حتى (اختياري)') }}</label><input class="input mono" type="date" name="valid_to" value="{{ old('valid_to', $assigned?->pivot?->valid_to) }}"></div>
          </div>

          <div class="row mt-16">
            <button class="btn btn-primary" type="submit">{{ __('حفظ مواقع العمل') }}</button>
            <a class="btn btn-ghost" href="{{ route('admin.transfers.locations', ['employee' => $selected->id]) }}">{{ __('إلغاء') }}</a>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div class="card-title">{{ __('المواقع المسندة حالياً') }}</div>
        <div class="card-sub">{{ __('يُستخدم الموقع الأساسي في التقارير، ويمكن البصم من أي موقع مسند.') }}</div>
      </div>
      <div class="card-body" style="display:flex;gap:10px;flex-wrap:wrap">
        @forelse ($selected->locations as $location)
          <span class="badge {{ $location->pivot->is_primary ? 'b-success' : 'b-neutral' }}">
            {{ $location->name_ar }} · {{ $location->geofence_radius_m }}{{ __('م') }}
            @if ($location->pivot->is_primary) · {{ __('أساسي') }} @endif
            @if ($location->pivot->valid_to) · {{ __('حتى') }} {{ $location->pivot->valid_to }} @endif
          </span>
        @empty
          <span class="muted">{{ __('لا توجد مواقع مسندة — سيُستخدم الموقع الأساسي فقط.') }}</span>
        @endforelse
      </div>
    </div>
  @else
    <div class="card">
      <div class="card-body">
        <div class="table-wrap">
          <table class="tbl">
            <thead>
              <tr><th>{{ __('الموظف') }}</th><th>{{ __('الموقع الأساسي') }}</th><th>{{ __('مواقع مسندة') }}</th><th></th></tr>
            </thead>
            <tbody>
              @foreach ($employees as $employee)
                <tr>
                  <td>
                    <div class="person">
                      <span class="avatar">{{ mb_substr($employee->full_name_ar, 0, 1) }}</span>
                      <div>
                        <div class="p-name">{{ $employee->full_name_ar }}</div>
                        <div class="p-meta mono">{{ $employee->employee_number }}</div>
                      </div>
                    </div>
                  </td>
                  <td class="small">{{ $employee->workLocation?->name_ar ?? '—' }}</td>
                  <td class="num">{{ $allowedCounts[$employee->id] ?? 0 }}</td>
                  <td class="num">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.transfers.locations', ['employee' => $employee->id]) }}">{{ __('إدارة المواقع') }}</a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @endif
@endsection
