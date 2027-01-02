@extends('admin.layout')
@section('title', __('نقل موظف'))
@section('crumb', __('التنقلات / نقل جديد'))
@section('page', 'transfers')
@section('content')
  <div class="page-head">
    <div><h1 class="page-title">{{ __('تسجيل نقل موظف بين المواقع') }}</h1><p class="page-desc">{{ __('يُحدَّث الموقع الأساسي للموظف ويُحفظ سجل النقل مع الموقع السابق والجديد.') }}</p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="{{ route('admin.transfers.index') }}">{{ __('رجوع') }}</a></div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    <form method="POST" action="{{ route('admin.transfers.store') }}" data-confirm="{{ __('تنفيذ نقل الموظف إلى الموقع الجديد؟') }}">
      @csrf
      <div class="form-grid two">
        <div class="field">
          <label>{{ __('الموظف') }}</label>
          <select class="select" name="employee_id" required>
            <option value="">{{ __('اختر الموظف…') }}</option>
            @foreach ($employees as $employee)
              <option value="{{ $employee->id }}" @selected((int) old('employee_id', $selectedEmployee) === $employee->id)>
                {{ $employee->employee_number }} — {{ $employee->full_name_ar }} ({{ $employee->workLocation?->name_ar ?? __('بدون موقع') }})
              </option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label>{{ __('إلى موقع') }}</label>
          <select class="select" name="to_location_id" required>
            <option value="">{{ __('اختر الموقع الجديد…') }}</option>
            @foreach ($locations as $location)
              <option value="{{ $location->id }}" @selected(old('to_location_id') == $location->id)>{{ $location->name_ar }} — {{ $location->city ?? '' }}</option>
            @endforeach
          </select>
        </div>
        <div class="field"><label>{{ __('تاريخ النقل') }}</label><input class="input mono" type="date" name="transferred_at" value="{{ old('transferred_at', now()->toDateString()) }}" required></div>
        <div class="field"><label>{{ __('السبب') }}</label><input class="input" name="reason" value="{{ old('reason') }}" placeholder="{{ __('إعادة توزيع، حاجة تشغيلية…') }}"></div>
      </div>
      <div class="row mt-16">
        <button class="btn btn-primary" type="submit">{{ __('تسجيل النقل') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.transfers.index') }}">{{ __('إلغاء') }}</a>
      </div>
    </form>
  </div></div>
@endsection
