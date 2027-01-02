@extends('admin.layout')

@section('title', __('الأقسام والمسميات'))
@section('crumb', __('الأقسام والمسميات'))
@section('page', 'departments')

@push('head')
<style>
  .org { display:flex; flex-direction:column; align-items:center; gap:0; }
  .org-node { background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 18px; box-shadow:var(--shadow-sm); text-align:center; min-width:180px; position:relative; transition:border-color .15s; }
  a.org-node:hover { border-color:var(--brand-400); }
  .org-node.root { background:var(--brand-900); color:#fff; border-color:var(--brand-900); }
  .org-node .on-t { font-weight:700; font-size:13.5px; }
  .org-node .on-s { font-size:11px; color:var(--ink-400); }
  .org-node.root .on-s { color:rgba(255,255,255,.55); }
  .org-line { width:2px; height:22px; background:var(--line-strong); }
  .org-row { display:flex; gap:14px; flex-wrap:wrap; justify-content:center; position:relative; padding-top:22px; }
  .org-row::before { content:""; position:absolute; top:0; left:10%; right:10%; height:2px; background:var(--line-strong); }
  .org-row > *::before { content:""; position:absolute; top:-22px; left:50%; width:2px; height:22px; background:var(--line-strong); }
  .org-branch { display:flex; flex-direction:column; align-items:center; position:relative; }
  .org-branch > .org-row { padding-top:22px; }
  .org-branch > .org-row::before { left:20%; right:20%; }
  .form-card { scroll-margin-top:90px; }
</style>
@endpush

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('الأقسام والمسميات الوظيفية') }}</h1>
      <p class="page-desc">{{ __('الهيكل التنظيمي للمؤسسة ·') }} {{ $departments->count() }} {{ __('أقسام ·') }} {{ $positions->count() }} {{ __('مسمى وظيفي ·') }} {{ $totalEmployees }} {{ __('موظف') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.job-positions.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('مسمى وظيفي') }}
      </a>
      <a class="btn btn-primary" href="{{ route('admin.departments.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('قسم جديد') }}
      </a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div class="card-title">{{ __('الهيكل التنظيمي') }}</div>
      <div class="right"><span class="badge b-neutral no-dot">{{ $departments->count() }} {{ __('أقسام ·') }} {{ $totalEmployees }} {{ __('موظف') }}</span></div>
    </div>
    <div class="card-body" style="padding:26px 20px 30px">
      <div class="org">
        <div class="org-node root">
          <div class="on-t">{{ __('الإدارة العامة') }}</div>
          <div class="on-s">Maggadit Attendance · {{ $totalEmployees }} {{ __('موظف') }}</div>
        </div>

        @if ($roots->isNotEmpty())
          <div class="org-line"></div>
          <div class="org-row">
            @foreach ($roots as $root)
              <div class="org-branch">
                <a class="org-node" href="{{ route('admin.departments.show', $root) }}">
                  <div class="on-t">{{ $root->name_ar }}</div>
                  <div class="on-s">{{ $root->employees_count }} {{ __('موظف ·') }} {{ $root->positions_count }} {{ __('مسميات') }}</div>
                </a>

                @if ($root->children->isNotEmpty())
                  <div class="org-line"></div>
                  <div class="org-row">
                    @foreach ($root->children as $child)
                      <a class="org-node" href="{{ route('admin.departments.show', $child) }}">
                        <div class="on-t">{{ $child->name_ar }}</div>
                        <div class="on-s">{{ $child->employees_count }} {{ __('موظف ·') }} {{ $child->positions_count }} {{ __('مسميات') }}</div>
                      </a>
                    @endforeach
                  </div>
                @endif
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  </div>

  <div class="split-even">
    <div class="card">
      <div class="card-head">
        <div class="card-title">{{ __('الأقسام') }}</div>
        <div class="right"><a class="btn btn-ghost btn-sm" href="{{ route('admin.departments.create') }}">{{ __('إضافة قسم') }}</a></div>
      </div>
      @can('departments.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-departments',
        'action' => route('admin.departments.bulk-destroy'),
        'selectedLabel' => __('قسم محدد'),
        'confirm' => __('حذف الأقسام المحددة؟ سيتم تخطي الأقسام المرتبطة بموظفين أو أقسام فرعية.'),
      ])
    @endcan
    @can('job-positions.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-dept-positions',
        'action' => route('admin.job-positions.bulk-destroy'),
        'selectedLabel' => __('مسمى محدد'),
        'confirm' => __('حذف المسميات الوظيفية المحددة؟'),
      ])
    @endcan
    <div class="table-wrap">
        <table class="tbl">
          <thead><tr>@can('departments.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-departments'])@endcan<th>{{ __('القسم') }}</th><th>{{ __('المدير') }}</th><th>{{ __('الموظفون') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
          <tbody>
            @forelse ($departments as $department)
              <tr>
                @can('departments.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-departments', 'id' => $department->id, 'label' => $department->name_ar])@endcan
                <td>
                  <b>{{ $department->name_ar }}</b>
                  <div class="sub mono">{{ $department->code }}@if ($department->parent) · {{ $department->parent->name_ar }}@endif</div>
                </td>
                <td class="small">{{ $department->manager?->full_name_ar ?? '—' }}</td>
                <td class="num">{{ $department->employees_count }}</td>
                <td>
                  <span class="badge {{ $department->is_active ? 'b-success' : 'b-neutral' }}">{{ $department->is_active ? __('نشط') : __('موقوف') }}</span>
                </td>
                <td>
                  <div class="table-actions">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.departments.show', $department) }}">{{ __('عرض') }}</a>
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.departments.edit', $department) }}">{{ __('تعديل') }}</a>
                    @can('departments.delete')
                      @include('admin.partials.delete-form', [
                        'action' => route('admin.departments.destroy', $department),
                        'confirm' => __('حذف قسم').' '.$department->name_ar.'؟ '.__('لا يمكن الحذف إذا كان القسم يحتوي على موظفين.'),
                      ])
                    @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="muted" style="text-align:center;padding:26px">{{ __('لا توجد أقسام.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div class="card-title">{{ __('المسميات الوظيفية') }}</div>
        <div class="right">
          <span class="badge b-neutral no-dot">{{ $positions->count() }} {{ __('مسمى') }}</span>
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.job-positions.create') }}">{{ __('مسمى جديد') }}</a>
        </div>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr>@can('job-positions.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-dept-positions'])@endcan<th>{{ __('المسمى') }}</th><th>{{ __('القسم') }}</th><th>{{ __('الموظفون') }}</th><th></th></tr></thead>
          <tbody>
            @forelse ($positions as $position)
              <tr>
                @can('job-positions.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-dept-positions', 'id' => $position->id, 'label' => $position->title_ar])@endcan
                <td>
                  <b>{{ $position->title_ar }}</b>
                  <div class="sub mono">{{ $position->code }}</div>
                </td>
                <td class="small muted">{{ $position->department?->name_ar ?? '—' }}</td>
                <td class="num">{{ $position->employees_count }}</td>
                <td>
                  <div class="table-actions">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.job-positions.show', $position) }}">{{ __('عرض') }}</a>
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.job-positions.edit', $position) }}">{{ __('تعديل') }}</a>
                    @can('job-positions.delete')
                      @include('admin.partials.delete-form', [
                        'action' => route('admin.job-positions.destroy', $position),
                        'confirm' => __('حذف المسمى الوظيفي').' '.$position->title_ar.'؟',
                      ])
                    @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="muted" style="text-align:center;padding:26px">{{ __('لا توجد مسميات.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

@endsection
