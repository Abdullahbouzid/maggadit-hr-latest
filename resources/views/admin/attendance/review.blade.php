@extends('admin.layout')

@section('title', __('مراجعة المحاولات'))
@section('crumb', __('مراجعة المحاولات'))
@section('page', 'attendance-review')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $result === 'approved' ? __('المحاولات المعتمدة') : __('مراجعة محاولات التسجيل المرفوضة') }}</h1>
      <p class="page-desc">{{ __('محاولات خارج النطاق الجغرافي أو بموقع وهمي — يمكن اعتماد المحاولة بسبب موثّق، فيُسجَّل الحضور أو الانصراف ويُحفظ التبرير في سجل التدقيق.') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="{{ route('admin.attendance.index') }}">{{ __('سجلات الحضور') }}</a>
    </div>
  </div>

  <div class="tabs" style="display:flex;gap:6px;margin-bottom:14px">
    <a class="btn {{ $result === 'rejected' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('admin.attendance.review') }}">
      {{ __('مرفوضة') }} <span class="badge b-neutral no-dot" style="margin-inline-start:6px">{{ $rejectedCount }}</span>
    </a>
    <a class="btn {{ $result === 'approved' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('admin.attendance.review', ['result' => 'approved']) }}">
      {{ __('معتمدة') }} <span class="badge b-neutral no-dot" style="margin-inline-start:6px">{{ $approvedCount }}</span>
    </a>
  </div>

  @if ($result === 'rejected')
    <div class="card mb-16">
      <div class="card-body" style="padding:14px 20px">
        <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
          <div class="field" style="width:240px">
            <label>{{ __('سبب الرفض') }}</label>
            <select class="select" name="reason">
              <option value="">{{ __('كل الأسباب') }}</option>
              @foreach ($reasons as $reason)
                <option value="{{ $reason }}" @selected(request('reason') === $reason)>{{ $reason }}</option>
              @endforeach
            </select>
          </div>
          <button class="btn btn-primary" type="submit">{{ __('تصفية') }}</button>
          <a class="btn btn-ghost" href="{{ route('admin.attendance.review') }}">{{ __('مسح') }}</a>
        </form>
      </div>
    </div>
  @endif

  <div class="card">
    @can('attendance.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-attendance-events',
        'action' => route('admin.attendance.review.bulk-destroy'),
        'selectedLabel' => __('محاولة محددة'),
        'confirm' => __('حذف المحاولات المحددة؟ لا يمكن التراجع.'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            @can('attendance.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-attendance-events'])@endcan
            <th>{{ __('الموظف') }}</th>
            <th>{{ __('موقع العمل') }}</th>
            <th>{{ __('العملية') }}</th>
            <th>{{ __('السبب') }}</th>
            <th>{{ __('المسافة') }}</th>
            <th>{{ __('الإحداثيات المرسلة') }}</th>
            <th>{{ __('الجهاز') }}</th>
            <th>{{ __('الوقت') }}</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($events as $event)
            <tr>
              @can('attendance.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-attendance-events', 'id' => $event->id, 'label' => $event->employee?->full_name_ar])@endcan
              <td>
                <div class="person">
                  <span class="avatar {{ $result === 'approved' ? 'green' : 'red' }}">{{ mb_substr($event->employee?->full_name_ar ?? __('م'), 0, 1) }}</span>
                  <div>
                    <div class="p-name">{{ $event->employee?->full_name_ar }}</div>
                    <div class="p-meta mono">{{ $event->employee?->employee_number }}</div>
                  </div>
                </div>
              </td>
              <td class="small">{{ $event->workLocation?->name_ar ?? $event->employee?->workLocation?->name_ar ?? '—' }}</td>
              <td class="small">{{ $event->type === 'check_in' ? __('حضور') : __('انصراف') }}</td>
              <td>
                @if ($result === 'approved')
                  <span class="badge b-success">{{ __('معتمدة') }}</span>
                  <div class="sub small">{{ $event->meta['approval_reason'] ?? '—' }}</div>
                @else
                  <span class="badge b-danger">{{ $event->rejection_reason }}</span>
                @endif
              </td>
              <td class="num">{{ $event->distance_m !== null ? $event->distance_m.__(' م') : '—' }}</td>
              <td class="small mono">
                @if ($event->latitude && $event->longitude)
                  {{ number_format((float) $event->latitude, 5) }}, {{ number_format((float) $event->longitude, 5) }}
                @else
                  —
                @endif
              </td>
              <td class="small">{{ $event->device ?? '—' }}</td>
              <td class="num small">{{ $event->event_at?->format('Y-m-d H:i') }}</td>
              <td>
                <div class="table-actions">
                  @if ($result === 'rejected' && auth()->user()?->can('attendance.approve'))
                    <details class="approve-box">
                      <summary class="btn btn-success btn-sm">{{ __('اعتماد المحاولة') }}</summary>
                      <form method="POST" action="{{ route('admin.attendance.review.approve', $event) }}" class="approve-form" data-confirm="{{ __('اعتماد هذه المحاولة وتسجيلها في الحضور؟') }}">
                        @csrf
                        <label class="small">{{ __('سبب الموافقة (إلزامي)') }}</label>
                        <textarea class="input" name="reason" rows="3" required minlength="5" maxlength="500"
                                  placeholder="{{ __('مثال: تعطّل GPS في الجهاز وتم التحقق من الحضور مع المشرف المباشر.') }}">{{ old('reason') }}</textarea>
                        <div class="row" style="gap:8px;margin-top:8px">
                          <button class="btn btn-success btn-sm" type="submit">{{ __('تأكيد الاعتماد') }}</button>
                          <span class="muted small">{{ __('سيُسجَّل الحضور/الانصراف ويُحفظ السبب في سجل التدقيق.') }}</span>
                        </div>
                      </form>
                    </details>
                  @endif
                  @if ($result === 'approved')
                    @if ($event->record)
                      <a class="btn btn-ghost btn-sm" href="{{ route('admin.attendance.show', $event->record) }}">{{ __('سجل الحضور') }}</a>
                    @endif
                  @else
                    @can('attendance.delete')
                      @include('admin.partials.delete-form', [
                        'action' => route('admin.attendance.review.destroy', $event),
                        'confirm' => __('حذف المحاولة المرفوضة') . ' — ' . ($event->event_at?->format('Y-m-d H:i') ?? '') . '؟',
                      ])
                    @endcan
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="10" class="muted" style="text-align:center;padding:30px">{{ $result === 'approved' ? __('لا توجد محاولات معتمدة.') : __('لا توجد محاولات مرفوضة.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $events])
  </div>
@endsection
