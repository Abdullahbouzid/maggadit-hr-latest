@extends('admin.layout')

@section('title', __('استرداد الموظفين'))
@section('crumb', __('الموظفون / استرداد'))
@section('page', 'employees')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('استرداد الموظفين') }}</h1>
      <p class="page-desc">{{ __('ارفع ملف Excel أو CSV لإضافة الموظفين أو تحديث بياناتهم دفعة واحدة.') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="{{ route('admin.employees.index') }}">{{ __('رجوع للقائمة') }}</a>
    </div>
  </div>

  <div class="grid g2 mb-16" style="align-items:start">
    <div class="card">
      <div class="card-head">
        <div>
          <div class="card-title">{{ __('١. تنزيل قالب الاسترداد') }}</div>
          <div class="card-sub">{{ __('يحتوي القالب على الأعمدة المطلوبة وصف مثال وورقة بالقيم المسموحة.') }}</div>
        </div>
      </div>
      <div class="card-body">
        <ul class="small muted" style="margin:0 0 14px;padding-inline-start:18px;line-height:2">
          <li>{{ __('الرقم الوظيفي والاسم بالعربية إجباريان، وباقي الأعمدة اختيارية.') }}</li>
          <li>{{ __('يُستخدم الرقم الوظيفي لمطابقة الموظف: إن وُجد يُحدَّث، وإن لم يوجد يُضاف.') }}</li>
          <li>{{ __('القسم والمسمى وموقع العمل تُطابق بالاسم أو الرمز.') }}</li>
        </ul>
        <a class="btn btn-primary" href="{{ route('admin.employees.import.template') }}">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-download"></use></svg>
          {{ __('تنزيل القالب (Excel)') }}
        </a>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <div class="card-title">{{ __('٢. استرداد الملف') }}</div>
          <div class="card-sub">{{ __('القيم الافتراضية تُطبَّق على أي صف لا يحتوي على القيمة المقابلة.') }}</div>
        </div>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.employees.import.store') }}" enctype="multipart/form-data" data-confirm="{{ __('استيراد بيانات الموظفين من الملف؟') }}">
          @csrf
          <div class="field">
            <label>{{ __('الملف (xlsx / csv)') }}</label>
            <input class="input" type="file" name="file" accept=".xlsx,.csv,.txt" required>
          </div>

          <div class="card-title" style="font-size:12.5px;margin:14px 0 8px">{{ __('القيم الافتراضية للصفوف الناقصة') }}</div>
          <div class="form-grid two">
            <div class="field">
              <label>{{ __('القسم') }}</label>
              <select class="select" name="department_id">
                <option value="">{{ __('بدون افتراضي') }}</option>
                @foreach ($departments as $department)
                  <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name_ar }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label>{{ __('المسمى الوظيفي') }}</label>
              <select class="select" name="job_position_id">
                <option value="">{{ __('بدون افتراضي') }}</option>
                @foreach ($positions as $position)
                  <option value="{{ $position->id }}" @selected(old('job_position_id') == $position->id)>{{ $position->title_ar }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label>{{ __('موقع العمل') }}</label>
              <select class="select" name="work_location_id">
                <option value="">{{ __('بدون افتراضي') }}</option>
                @foreach ($locations as $location)
                  <option value="{{ $location->id }}" @selected(old('work_location_id') == $location->id)>{{ $location->name_ar }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label>{{ __('نوع الدوام') }}</label>
              <select class="select" name="employment_type">
                <option value="">{{ __('بدون افتراضي') }}</option>
                @foreach (['full_time' => __('دوام كامل'), 'part_time' => __('دوام جزئي'), 'contract' => __('عقد'), 'remote' => __('عن بُعد')] as $value => $label)
                  <option value="{{ $value }}" @selected(old('employment_type') === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label>{{ __('الحالة') }}</label>
              <select class="select" name="status">
                <option value="">{{ __('بدون افتراضي') }}</option>
                @foreach ($statuses as $status)
                  <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->getLabel() }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label>{{ __('تاريخ التوظيف') }}</label>
              <input class="input mono" type="date" name="hire_date" value="{{ old('hire_date') }}">
            </div>
          </div>

          <div class="row mt-16">
            <button class="btn btn-primary" type="submit">{{ __('بدء الاسترداد') }}</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('حالة الاسترداد') }}</div>
        <div class="card-sub">{{ __('نتيجة آخر ملف تم رفعه، مع الصفوف التي تعذّرت معالجتها.') }}</div>
      </div>
      @if ($report)
        <div class="right">
          <span class="badge b-success no-dot">{{ $report['created'] }} {{ __('جديد') }}</span>
          <span class="badge b-info no-dot">{{ $report['updated'] }} {{ __('تحديث') }}</span>
          <span class="badge {{ $report['skipped'] > 0 ? 'b-danger' : 'b-neutral' }} no-dot">{{ $report['skipped'] }} {{ __('متجاوز') }}</span>
        </div>
      @endif
    </div>
    <div class="card-body">
      @if (! $report)
        <div class="empty" style="padding:26px 0;text-align:center">
          <div class="muted small">{{ __('لم يتم استرداد أي ملف بعد.') }}</div>
        </div>
      @else
        <div class="grid g4 mb-16">
          <div class="stat" style="padding:13px"><div class="stat-label">{{ __('صفوف مقروءة') }}</div><div class="stat-value" style="font-size:20px">{{ $report['rows'] }}</div></div>
          <div class="stat" style="padding:13px"><div class="stat-label">{{ __('موظفون جدد') }}</div><div class="stat-value" style="font-size:20px">{{ $report['created'] }}</div></div>
          <div class="stat" style="padding:13px"><div class="stat-label">{{ __('تحديثات') }}</div><div class="stat-value" style="font-size:20px">{{ $report['updated'] }}</div></div>
          <div class="stat" style="padding:13px"><div class="stat-label">{{ __('صفوف متجاوزة') }}</div><div class="stat-value" style="font-size:20px">{{ $report['skipped'] }}</div></div>
        </div>

        @if (count($report['errors']) > 0)
          <div class="table-wrap">
            <table class="tbl">
              <thead><tr><th style="width:90px">{{ __('الصف') }}</th><th style="width:170px">{{ __('العمود') }}</th><th>{{ __('الخطأ') }}</th></tr></thead>
              <tbody>
                @foreach ($report['errors'] as $error)
                  <tr>
                    <td class="mono">{{ $error['row'] }}</td>
                    <td class="mono small">{{ $error['column'] }}</td>
                    <td class="small">{{ $error['message'] }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="alert alert-success" style="margin-bottom:0">
            <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-check-circle"></use></svg>
            {{ __('تم استرداد كل الصفوف دون أخطاء.') }}
          </div>
        @endif
      @endif
    </div>
  </div>
@endsection
