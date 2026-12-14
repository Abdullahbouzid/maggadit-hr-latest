@extends('admin.layout')

@section('title', __('الموظفون'))
@section('crumb', __('الموظفون'))
@section('page', 'employees')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('الموظفون') }}</h1>
      <p class="page-desc">{{ $employees->total() }} {{ __('موظف · بيانات الموظفين ومواقع العمل والمديرين المباشرين') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.reports.export') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-download"></use></svg> {{ __('تصدير القائمة') }}
      </a>
      <a class="btn btn-primary" href="{{ route('admin.employees.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('إضافة موظف') }}
      </a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-users"></use></svg></div>
        <div><div class="stat-label">{{ __('إجمالي الموظفين') }}</div><div class="stat-value" style="font-size:22px">{{ $counts['total'] }}</div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon green"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-user-check"></use></svg></div>
        <div><div class="stat-label">{{ __('نشط') }}</div><div class="stat-value" style="font-size:22px">{{ $counts['active'] }}</div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon amber"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-alert"></use></svg></div>
        <div><div class="stat-label">{{ __('موقوف') }}</div><div class="stat-value" style="font-size:22px">{{ $counts['suspended'] }}</div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon red"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-x-circle"></use></svg></div>
        <div><div class="stat-label">{{ __('منتهي الخدمة') }}</div><div class="stat-value" style="font-size:22px">{{ $counts['terminated'] }}</div></div>
      </div>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:16px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="flex:1;min-width:200px">
          <label>{{ __('بحث') }}</label>
          <div class="input-group">
            <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-search"></use></svg>
            <input class="input" name="q" placeholder="{{ __('الاسم، الرقم الوظيفي أو الهاتف…') }}" value="{{ request('q') }}">
          </div>
        </div>
        <div class="field" style="width:180px">
          <label>{{ __('القسم') }}</label>
          <select class="select" name="department">
            <option value="">{{ __('كل الأقسام') }}</option>
            @foreach ($departments as $department)
              <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:180px">
          <label>{{ __('الموقع') }}</label>
          <select class="select" name="location">
            <option value="">{{ __('كل المواقع') }}</option>
            @foreach ($locations as $location)
              <option value="{{ $location->id }}" @selected(request('location') == $location->id)>{{ $location->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:150px">
          <label>{{ __('الحالة') }}</label>
          <select class="select" name="status">
            <option value="">{{ __('الكل') }}</option>
            @foreach ($statuses as $status)
              <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->getLabel() }}</option>
            @endforeach
          </select>
        </div>
        <button class="btn btn-primary" type="submit">{{ __('تصفية') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.employees.index') }}">{{ __('مسح') }}</a>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th>{{ __('الموظف') }}</th><th>{{ __('القسم') }}</th><th>{{ __('المسمى الوظيفي') }}</th><th>{{ __('الموقع') }}</th><th>{{ __('الدوام') }}</th><th>{{ __('الهاتف') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('إجراءات') }}</th></tr>
        </thead>
        <tbody>
          @forelse ($employees as $employee)
            <tr>
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($employee->full_name_ar, 0, 1) }}</span>
                  <div>
                    <div class="p-name"><a href="{{ route('admin.employees.show', $employee) }}">{{ $employee->full_name_ar }}</a></div>
                    <div class="p-meta mono">{{ $employee->employee_number }}</div>
                  </div>
                </div>
              </td>
              <td class="small">{{ $employee->department?->name_ar ?? '—' }}</td>
              <td class="small">{{ $employee->jobPosition?->title_ar ?? '—' }}</td>
              <td class="small">{{ $employee->workLocation?->name_ar ?? '—' }}</td>
              <td class="num small">{{ $employee->start_time }} — {{ $employee->end_time }}</td>
              <td class="num small">{{ $employee->phone ?? '—' }}</td>
              <td>
                <span class="badge {{ ['active' => 'b-success', 'suspended' => 'b-warning', 'resigned' => 'b-neutral', 'terminated' => 'b-danger'][$employee->status->value] ?? 'b-neutral' }}">
                  {{ $employee->status->getLabel() }}
                </span>
              </td>
              <td>
                <div class="table-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.employees.show', $employee) }}">{{ __('عرض') }}</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.employees.edit', $employee) }}">{{ __('تعديل') }}</a>
                  @can('employees.delete')
                    @include('admin.partials.delete-form', [
                      'action' => route('admin.employees.destroy', $employee),
                      'confirm' => __('حذف الموظف').' '.$employee->full_name_ar.'؟',
                    ])
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="muted" style="text-align:center;padding:30px">{{ __('لا يوجد موظفون مطابقون.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $employees])
  </div>
@endsection
