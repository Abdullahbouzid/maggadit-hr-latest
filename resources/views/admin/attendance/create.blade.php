@extends('admin.layout')

@section('title', __('تسجيل حضور يدوي'))
@section('crumb', __('تسجيل حضور يدوي'))
@section('page', 'attendance')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('تسجيل حضور يدوي') }}</h1>
      <p class="page-desc">{{ __('كل تعديل يدوي يتطلب سبباً ويُسجَّل في سجل التدقيق مع المستخدم المنفّذ.') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="{{ route('admin.attendance.index') }}">{{ __('رجوع') }}</a>
    </div>
  </div>

  <div class="card" style="max-width:820px">
    <div class="card-body">
      <form method="POST" action="{{ route('admin.attendance.store') }}" data-confirm="{{ __('تسجيل سجل حضور يدوي؟') }}">
        @csrf
        <div class="form-grid two">
          <div class="field">
            <label>{{ __('الموظف') }}</label>
            <select class="select" name="employee_id" required>
              <option value="">{{ __('اختر الموظف…') }}</option>
              @foreach ($employees as $employee)
                <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->employee_number }} — {{ $employee->full_name_ar }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label>{{ __('الموقع') }}</label>
            <select class="select" name="work_location_id">
              <option value="">{{ __('موقع الموظف الأساسي') }}</option>
              @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected(old('work_location_id') == $location->id)>{{ $location->name_ar }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label>{{ __('تاريخ الدوام') }}</label>
            <input class="input mono" type="date" name="work_date" value="{{ old('work_date', now()->toDateString()) }}" required>
          </div>
          <div class="field">
            <label>{{ __('الحالة') }}</label>
            <select class="select" name="status" required>
              @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->getLabel() }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label>{{ __('وقت الحضور') }}</label>
            <input class="input mono" type="datetime-local" name="check_in_at" value="{{ old('check_in_at', now()->format('Y-m-d\TH:i')) }}">
          </div>
          <div class="field">
            <label>{{ __('وقت الانصراف') }}</label>
            <input class="input mono" type="datetime-local" name="check_out_at" value="{{ old('check_out_at') }}">
          </div>
        </div>

        <div class="field mt-8">
          <label>{{ __('سبب التعديل (إلزامي)') }}</label>
          <textarea class="input" name="notes" required placeholder="{{ __('مثال: عطل في هاتف الموظف وتم التحقق من الحضور ميدانياً…') }}">{{ old('notes') }}</textarea>
        </div>

        <div class="row mt-8" style="gap:10px">
          <button class="btn btn-primary" type="submit">{{ __('حفظ التسجيل') }}</button>
          <a class="btn btn-ghost" href="{{ route('admin.attendance.index') }}">{{ __('إلغاء') }}</a>
        </div>
      </form>
    </div>
  </div>
@endsection
