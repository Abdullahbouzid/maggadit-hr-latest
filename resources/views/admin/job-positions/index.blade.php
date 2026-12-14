@extends('admin.layout')
@section('title', __('المسميات الوظيفية'))
@section('crumb', __('المسميات الوظيفية'))
@section('page', 'departments')
@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('المسميات الوظيفية') }}</h1>
      <p class="page-desc">{{ $positions->count() }} {{ __('مسمى · تُستخدم في ملفات الموظفين والتقارير') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="{{ route('admin.departments.index') }}">{{ __('الهيكل التنظيمي') }}</a>
      <a class="btn btn-primary" href="{{ route('admin.job-positions.create') }}">{{ __('مسمى جديد') }}</a>
    </div>
  </div>
  <div class="card mb-16">
    <div class="card-body">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="width:240px"><label>{{ __('القسم') }}</label>
          <select class="select" name="department">
            <option value="">{{ __('كل الأقسام') }}</option>
            @foreach ($departments as $department)
              <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:220px"><label>{{ __('بحث') }}</label><input class="input" name="q" value="{{ request('q') }}" placeholder="{{ __('اسم المسمى…') }}"></div>
        <button class="btn btn-primary" type="submit">{{ __('تصفية') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.job-positions.index') }}">{{ __('مسح') }}</a>
      </form>
    </div>
  </div>
  <div class="card">
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>{{ __('المسمى') }}</th><th>{{ __('القسم') }}</th><th>{{ __('الموظفون') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('إجراءات') }}</th></tr></thead>
        <tbody>
          @forelse ($positions as $position)
            <tr>
              <td><b>{{ $position->title_ar }}</b><div class="sub mono">{{ $position->code }}@if ($position->title_en) · {{ $position->title_en }}@endif</div></td>
              <td class="small">{{ $position->department?->name_ar ?? '—' }}</td>
              <td class="num">{{ $position->employees_count }}</td>
              <td><span class="badge {{ $position->is_active ? 'b-success' : 'b-neutral' }}">{{ $position->is_active ? __('نشط') : __('موقوف') }}</span></td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.job-positions.show', $position) }}">{{ __('عرض') }}</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.job-positions.edit', $position) }}">{{ __('تعديل') }}</a>
              </div></td>
            </tr>
          @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد مسميات.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
