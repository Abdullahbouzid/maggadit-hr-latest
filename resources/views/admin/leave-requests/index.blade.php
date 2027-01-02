@extends('admin.layout')

@section('title', __('طلبات الإجازات'))
@section('crumb', __('طلبات الإجازات'))
@section('page', 'leave-requests')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('طلبات الإجازات') }}</h1>
      <p class="page-desc">{{ $counts['pending'] }} {{ __('بانتظار الاعتماد ·') }} {{ $counts['approved'] }} {{ __('معتمد ·') }} {{ $counts['rejected'] }} {{ __('مرفوض') }}</p>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:16px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="width:170px">
          <label>{{ __('الحالة') }}</label>
          <select class="select" name="status">
            <option value="">{{ __('كل الحالات') }}</option>
            @foreach ($statuses as $status)
              <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->getLabel() }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:190px">
          <label>{{ __('نوع الإجازة') }}</label>
          <select class="select" name="type">
            <option value="">{{ __('كل الأنواع') }}</option>
            @foreach ($types as $type)
              <option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="flex:1;min-width:200px">
          <label>{{ __('بحث') }}</label>
          <div class="input-group">
            <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-search"></use></svg>
            <input class="input" name="q" placeholder="{{ __('اسم الموظف أو الرقم الوظيفي…') }}" value="{{ request('q') }}">
          </div>
        </div>
        <button class="btn btn-primary" type="submit">{{ __('تصفية') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.leave-requests.index') }}">{{ __('مسح') }}</a>
      </form>
    </div>
  </div>

  <div class="card">
    @can('leave-requests.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-leave-requests',
        'action' => route('admin.leave-requests.bulk-destroy'),
        'selectedLabel' => __('طلب إجازة محدد'),
        'confirm' => __('حذف طلبات الإجازات المحددة؟ سيتم إرجاع الرصيد للطلبات المعتمدة.'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            @can('leave-requests.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-leave-requests'])@endcan
            <th>{{ __('الموظف') }}</th>
            <th>{{ __('نوع الإجازة') }}</th>
            <th>{{ __('من') }}</th>
            <th>{{ __('إلى') }}</th>
            <th>{{ __('المدة') }}</th>
            <th>{{ __('السبب') }}</th>
            <th>{{ __('الحالة') }}</th>
            <th>{{ __('اعتماد') }}</th>
            <th>{{ __('إجراءات') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($requests as $leave)
            <tr>
              @can('leave-requests.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-leave-requests', 'id' => $leave->id, 'label' => $leave->employee?->full_name_ar])@endcan
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($leave->employee?->full_name_ar ?? __('م'), 0, 1) }}</span>
                  <div>
                    <div class="p-name"><a href="{{ route('admin.leave-requests.show', $leave) }}">{{ $leave->employee?->full_name_ar }}</a></div>
                    <div class="p-meta mono">{{ $leave->employee?->employee_number }}</div>
                  </div>
                </div>
              </td>
              <td class="small">{{ $leave->leaveType?->name_ar }}</td>
              <td class="num">{{ $leave->start_date?->format('Y-m-d') }}</td>
              <td class="num">{{ $leave->end_date?->format('Y-m-d') }}</td>
              <td class="num">{{ rtrim(rtrim(number_format((float) $leave->days, 2), '0'), '.') }} {{ __('يوم') }}</td>
              <td class="small" style="max-width:220px">{{ \Illuminate\Support\Str::limit($leave->reason, 60) }}</td>
              <td>
                <span class="badge {{ ['pending' => 'b-warning', 'approved' => 'b-success', 'rejected' => 'b-danger', 'cancelled' => 'b-neutral'][$leave->status->value] ?? 'b-neutral' }}">
                  {{ $leave->status->getLabel() }}
                </span>
                @if ($leave->status->value === 'pending' && $leave->pendingStageLabel())
                  <div class="sub">{{ $leave->pendingStageLabel() }}</div>
                @endif
                @if ($leave->decision_notes)
                  <div class="sub" style="max-width:200px" title="{{ $leave->decision_notes }}">{{ \Illuminate\Support\Str::limit($leave->decision_notes, 45) }}</div>
                @endif
              </td>
              <td class="small">{{ $leave->decidedBy?->name ?? '—' }}</td>
              <td>
                <div class="table-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.leave-requests.show', $leave) }}">{{ __('عرض') }}</a>
                  @if ($leave->status->value === 'pending')
                    @can('leave-requests.approve')
                      @php
                        $pendingStep = $leave->pendingApproval();
                        $isHrApprover = auth()->user()?->hasAnyRole(\App\Services\Leave\LeaveRequestService::HR_ROLES) ?? false;
                        $managerStage = $pendingStep !== null && $pendingStep->level === 1 && ! $isHrApprover;
                      @endphp
                      <form class="inline-form" method="POST" action="{{ route('admin.leave-requests.approve', $leave) }}" data-confirm="{{ $managerStage ? __('اعتماد طلب إجازة') . ' ' . $leave->employee?->full_name_ar . ' ' . __('من المدير المباشر وإرساله للموارد البشرية؟') : __('اعتماد طلب إجازة') . ' ' . $leave->employee?->full_name_ar . ' ' . __('وخصم') . ' ' . rtrim(rtrim(number_format((float) $leave->days, 2), '0'), '.') . ' ' . __('يوم من الرصيد؟') }}">
                        @csrf
                        <button class="btn btn-primary btn-sm" type="submit">{{ $managerStage ? __('اعتماد المدير') : __('اعتماد نهائي') }}</button>
                      </form>
                      <a class="btn btn-danger btn-sm" href="{{ route('admin.leave-requests.reject.form', $leave) }}">{{ __('رفض') }}</a>
                    @endcan
                  @endif
                  @can('leave-requests.delete')
                    @include('admin.partials.delete-form', [
                      'action' => route('admin.leave-requests.destroy', $leave),
                      'confirm' => __('حذف طلب إجازة للموظف').' '.$leave->employee?->full_name_ar.'؟',
                    ])
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="10" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد طلبات مطابقة.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $requests])
  </div>
@endsection
