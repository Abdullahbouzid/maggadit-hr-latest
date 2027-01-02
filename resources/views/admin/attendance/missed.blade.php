@extends('admin.layout')

@section('title', __('انصرافات غير مسجلة'))
@section('crumb', __('انصرافات غير مسجلة'))
@section('page', 'attendance-missed')

@php
  $badge = [
    'pending' => 'b-warning',
    'approved' => 'b-success',
    'rejected' => 'b-danger',
  ];
@endphp

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('الانصرافات غير المسجلة') }}</h1>
      <p class="page-desc">{{ __('موظفون نسوا تسجيل الانصراف وأبلغوا عن وقت خروجهم مع السبب — راجع الطلب واعتمد الوقت الصحيح ليُحتسب يوم الدوام تلقائياً.') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.attendance.index') }}">{{ __('سجلات الحضور') }}</a>
    </div>
  </div>

  <div class="grid g3 mb-16">
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon amber"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-clock"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('قيد الانتظار') }}</div>
          <div class="stat-value">{{ $counts['pending'] }}</div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon green"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-check-circle"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('معتمدة') }}</div>
          <div class="stat-value">{{ $counts['approved'] }}</div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon red"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-x-circle"></use></svg></div>
        <div>
          <div class="stat-label">{{ __('مرفوضة') }}</div>
          <div class="stat-value">{{ $counts['rejected'] }}</div>
        </div>
      </div>
    </div>
  </div>

  <div class="tabs" style="display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap">
    <a class="btn {{ $status === 'pending' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('admin.attendance.missed.index') }}">
      {{ __('قيد الانتظار') }} <span class="badge b-neutral no-dot" style="margin-inline-start:6px">{{ $counts['pending'] }}</span>
    </a>
    <a class="btn {{ $status === 'approved' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('admin.attendance.missed.index', ['status' => 'approved']) }}">
      {{ __('معتمدة') }} <span class="badge b-neutral no-dot" style="margin-inline-start:6px">{{ $counts['approved'] }}</span>
    </a>
    <a class="btn {{ $status === 'rejected' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('admin.attendance.missed.index', ['status' => 'rejected']) }}">
      {{ __('مرفوضة') }} <span class="badge b-neutral no-dot" style="margin-inline-start:6px">{{ $counts['rejected'] }}</span>
    </a>
    <a class="btn {{ $status === 'all' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('admin.attendance.missed.index', ['status' => 'all']) }}">
      {{ __('الكل') }}
    </a>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:14px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="field" style="width:220px">
          <label>{{ __('بحث بالموظف') }}</label>
          <input class="input" type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('الاسم أو الرقم الوظيفي') }}">
        </div>
        <div class="field" style="width:190px">
          <label>{{ __('موقع العمل') }}</label>
          <select class="select" name="location">
            <option value="">{{ __('كل المواقع') }}</option>
            @foreach ($locations as $location)
              <option value="{{ $location->id }}" @selected(request('location') == $location->id)>{{ $location->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:190px">
          <label>{{ __('القسم') }}</label>
          <select class="select" name="department">
            <option value="">{{ __('كل الأقسام') }}</option>
            @foreach ($departments as $department)
              <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:150px">
          <label>{{ __('من تاريخ') }}</label>
          <input class="input" type="date" name="from" value="{{ request('from') }}">
        </div>
        <div class="field" style="width:150px">
          <label>{{ __('إلى تاريخ') }}</label>
          <input class="input" type="date" name="to" value="{{ request('to') }}">
        </div>
        <button class="btn btn-outline" type="submit">{{ __('تصفية') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.attendance.missed.index', ['status' => $status]) }}">{{ __('إعادة تعيين') }}</a>
      </form>
    </div>
  </div>

  <div class="card">
    @can('attendance.approve-checkout')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-missed-checkouts',
        'action' => route('admin.attendance.missed.bulk-destroy'),
        'selectedLabel' => __('طلب تصحيح محدد'),
        'confirm' => __('حذف طلبات تصحيح الانصراف المحددة؟'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            @can('attendance.approve-checkout')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-missed-checkouts'])@endcan
            <th>{{ __('الموظف') }}</th>
            <th>{{ __('موقع العمل') }}</th>
            <th>{{ __('تاريخ الدوام') }}</th>
            <th>{{ __('وقت الحضور') }}</th>
            <th>{{ __('وقت الانصراف المُبلَّغ') }}</th>
            <th>{{ __('ساعات العمل') }}</th>
            <th>{{ __('المبرر') }}</th>
            <th>{{ __('الحالة') }}</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($claims as $claim)
            @php
              $record = $claim->record;
              $checkIn = $record?->check_in_at;
              $claimedAt = $claim->claimed_check_out_at;
              $previewMinutes = $checkIn && $claimedAt
                ? max(0, (int) $checkIn->diffInMinutes($claimedAt))
                : null;
              $approvedAt = $claim->status->value === 'approved' ? $claim->approved_check_out_at : null;
            @endphp
            <tr>
              @can('attendance.approve-checkout')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-missed-checkouts', 'id' => $claim->id, 'label' => $claim->employee?->full_name_ar])@endcan
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($claim->employee?->full_name_ar ?? __('م'), 0, 1) }}</span>
                  <div>
                    <div class="p-name">{{ $claim->employee?->full_name_ar }}</div>
                    <div class="p-meta mono">{{ $claim->employee?->employee_number }} · {{ $claim->employee?->department?->name_ar ?? '—' }}</div>
                  </div>
                </div>
              </td>
              <td class="small">{{ $claim->employee?->workLocation?->name_ar ?? '—' }}</td>
              <td class="num small">{{ $claim->work_date->toDateString() }}</td>
              <td class="num small">{{ $checkIn ? $checkIn->format('H:i') : '—' }}</td>
              <td class="num small">
                <b>{{ $claimedAt ? $claimedAt->format('H:i') : '—' }}</b>
                @if ($approvedAt)
                  <div class="sub">{{ __('المعتمد') }}: {{ $approvedAt->format('H:i') }}</div>
                @endif
              </td>
              <td class="num small">
                @if ($approvedAt && $record)
                  {{ round(($record->worked_minutes ?? 0) / 60, 1) }} {{ __('ساعة') }}
                @elseif ($previewMinutes !== null)
                  <span class="muted">{{ __('تقديري') }}: {{ round($previewMinutes / 60, 1) }} {{ __('ساعة') }}</span>
                @else
                  —
                @endif
              </td>
              <td class="small" style="max-width:260px">{{ $claim->reason }}</td>
              <td>
                <span class="badge {{ $badge[$claim->status->value] ?? 'b-neutral' }}">{{ $claim->status->getLabel() }}</span>
                @if ($claim->decidedBy)
                  <div class="sub small">{{ $claim->decidedBy->name }} · {{ $claim->decided_at?->format('Y-m-d H:i') }}</div>
                @endif
                @if ($claim->decision_note)
                  <div class="sub small">{{ $claim->decision_note }}</div>
                @endif
              </td>
              <td>
                <div class="table-actions">
                  @if ($claim->status->value === 'pending')
                    <details class="approve-box">
                      <summary class="btn btn-success btn-sm">{{ __('اعتماد وقت الانصراف') }}</summary>
                      <form method="POST" action="{{ route('admin.attendance.missed.approve', $claim) }}" class="approve-form" data-confirm="{{ __('اعتماد وقت الانصراف المبلَّغ وتسوية سجل الحضور؟') }}">
                        @csrf
                        <label class="small">{{ __('وقت الانصراف المعتمد') }}</label>
                        <input class="input" type="time" name="check_out_time" value="{{ $claimedAt?->format('H:i') }}" required style="width:100%">
                        <label class="small" style="display:block;margin-top:8px">{{ __('سبب الاعتماد (إلزامي)') }}</label>
                        <textarea class="input" name="decision_note" rows="3" required minlength="3" maxlength="500" placeholder="{{ __('مثال: تم التحقق من المشرف المباشر وتأكيد وقت الخروج.') }}"></textarea>
                        <div class="row" style="gap:8px;margin-top:8px">
                          <button class="btn btn-success btn-sm" type="submit">{{ __('تأكيد الاعتماد') }}</button>
                          <span class="muted small">{{ __('سيُحتسب وقت العمل والتأخير من جديد.') }}</span>
                        </div>
                      </form>
                    </details>
                    <details class="approve-box">
                      <summary class="btn btn-ghost btn-sm">{{ __('رفض') }}</summary>
                      <form method="POST" action="{{ route('admin.attendance.missed.reject', $claim) }}" class="approve-form" data-confirm="{{ __('رفض طلب تصحيح الانصراف؟') }}">
                        @csrf
                        <label class="small">{{ __('سبب الرفض (إلزامي)') }}</label>
                        <textarea class="input" name="decision_note" rows="3" required minlength="3" maxlength="500" placeholder="{{ __('مثال: الوقت المُبلَّغ غير مطابق لسجل الدخول.') }}"></textarea>
                        <div class="row" style="gap:8px;margin-top:8px">
                          <button class="btn btn-danger btn-sm" type="submit">{{ __('تأكيد الرفض') }}</button>
                        </div>
                      </form>
                    </details>
                  @endif
                  @if ($record)
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.attendance.show', $record) }}">{{ __('سجل الحضور') }}</a>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="10" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد طلبات مطابقة.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $claims])
  </div>
@endsection
