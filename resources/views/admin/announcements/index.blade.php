@extends('admin.layout')

@section('title', __('الإعلانات'))
@section('crumb', __('الإعلانات'))
@section('page', 'announcements')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('إعلانات الإجازات') }}</h1>
      <p class="page-desc">{{ __('أعلن إجازة لكل الموظفين أو لقسم أو لموظفين محددين، وسجّل اليوم كإجازة في سجل الحضور تلقائياً.') }}</p>
    </div>
    <div class="page-actions">
      @can('announcements.create')
        <a class="btn btn-primary" href="{{ route('admin.announcements.create') }}">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('إعلان جديد') }}
        </a>
      @endcan
    </div>
  </div>

  @if ($active->isNotEmpty())
    <div class="card mb-16">
      <div class="card-head">
        <div class="card-title">{{ __('إعلانات سارية') }}</div>
        <div class="small muted">{{ __('مرئية لجميع المستخدمين') }}</div>
      </div>
      <div class="card-body" style="display:grid;gap:10px">
        @foreach ($active as $item)
          <a class="announce-card" href="{{ route('admin.announcements.show', $item) }}">
            <div class="stat-icon {{ $item->as_holiday ? 'amber' : 'green' }}" style="width:38px;height:38px">
              <svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-calendar"></use></svg>
            </div>
            <div style="flex:1;min-width:0">
              <div class="p-name">{{ $item->title }}</div>
              <div class="small muted">
                {{ $item->start_date->format('Y-m-d') }} → {{ $item->end_date->format('Y-m-d') }}
                · {{ $item->daysCount() }} {{ __('يوم') }}
                · {{ $item->targetLabel() }}
                @if ($item->leaveType) · {{ $item->leaveType->name_ar }} @endif
              </div>
            </div>
            <span class="badge {{ $item->applied_at ? 'b-success' : 'b-neutral' }}">
              {{ $item->applied_at ? __('مطبَّق') : __('غير مطبَّق') }}
            </span>
          </a>
        @endforeach
      </div>
    </div>
  @endif

  <div class="card">
    <div class="card-head">
      <form class="row wrap" method="GET" action="{{ route('admin.announcements.index') }}" style="gap:8px;flex:1">
        <input class="input" name="q" value="{{ request('q') }}" placeholder="{{ __('بحث بعنوان الإعلان…') }}" style="max-width:260px">
        <select class="select" name="target" style="max-width:200px">
          <option value="">{{ __('كل الفئات') }}</option>
          @foreach (['all' => __('جميع الموظفين'), 'departments' => __('أقسام محددة'), 'employees' => __('موظفون محددون')] as $value => $optionLabel)
            <option value="{{ $value }}" @selected(request('target') === $value)>{{ $optionLabel }}</option>
          @endforeach
        </select>
        <button class="btn btn-outline btn-sm" type="submit">{{ __('تصفية') }}</button>
      </form>
    </div>
    @can('announcements.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-announcements',
        'action' => route('admin.announcements.bulk-destroy'),
        'selectedLabel' => __('إعلان محدد'),
        'confirm' => __('حذف الإعلانات المحددة وسجلات الحضور المولّدة؟'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            @can('announcements.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-announcements'])@endcan
            <th>{{ __('الإعلان') }}</th>
            <th>{{ __('من') }}</th>
            <th>{{ __('إلى') }}</th>
            <th>{{ __('الفئة') }}</th>
            <th>{{ __('نوع الإجازة') }}</th>
            <th>{{ __('سجلات') }}</th>
            <th>{{ __('الحالة') }}</th>
            <th>{{ __('إجراءات') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($announcements as $item)
            <tr>
              @can('announcements.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-announcements', 'id' => $item->id, 'label' => $item->title_ar])@endcan
              <td>
                <b>{{ $item->title }}</b>
                <div class="sub">{{ $item->body ?: $item->title_en }}</div>
              </td>
              <td class="num">{{ $item->start_date->format('Y-m-d') }}</td>
              <td class="num">{{ $item->end_date->format('Y-m-d') }}</td>
              <td class="small">{{ $item->targetLabel() }}</td>
              <td class="small">{{ $item->leaveType?->name_ar ?: '—' }}</td>
              <td class="num">{{ $item->records_count }}</td>
              <td>
                <span class="badge {{ $item->applied_at ? 'b-success' : 'b-neutral' }}">
                  {{ $item->applied_at ? __('مطبَّق') : __('غير مطبَّق') }}
                </span>
              </td>
              <td>
                <div class="table-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.announcements.show', $item) }}">{{ __('عرض') }}</a>
                  @can('announcements.update')
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.announcements.edit', $item) }}">{{ __('تعديل') }}</a>
                  @endcan
                  @can('announcements.delete')
                    @include('admin.partials.delete-form', [
                      'action' => route('admin.announcements.destroy', $item),
                      'confirm' => __('حذف الإعلان وسجلات الحضور المولّدة؟'),
                      'label' => __('حذف'),
                    ])
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد إعلانات بعد.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $announcements])
  </div>
@endsection
