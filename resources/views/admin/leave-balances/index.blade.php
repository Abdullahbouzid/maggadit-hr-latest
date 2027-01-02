@extends('admin.layout')

@section('title', __('أرصدة الإجازات'))
@section('crumb', __('أرصدة الإجازات'))
@section('page', 'leave-balances')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('أرصدة الإجازات') }}</h1>
      <p class="page-desc">{{ __('يظهر كل موظف مرة واحدة بإجمالي رصيده. افتح صفحة الموظف لعرض أرصدة كل نوع إجازة وسجل الحركات.') }}</p>
      <div class="page-actions">
        <a class="btn btn-primary" href="{{ route('admin.leave-balances.charge.form') }}">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('شحن / خصم رصيد') }}
        </a>
      </div>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div class="card-title">{{ __('أرصدة الموظفين') }} — {{ $year }}</div>
      <form method="GET" class="row" style="gap:8px">
        <select class="select" name="year" style="width:110px">
          @foreach ($years as $y)
            <option value="{{ $y }}" @selected((int) $year === (int) $y)>{{ $y }}</option>
          @endforeach
        </select>
        <input class="input" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث بالاسم أو الرقم الوظيفي') }}" style="width:220px">
        <select class="select" name="type" style="width:180px">
          <option value="">{{ __('كل الأنواع') }}</option>
          @foreach ($types as $type)
            <option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->name_ar }}</option>
          @endforeach
        </select>
        <button class="btn btn-outline btn-sm" type="submit">{{ __('تصفية') }}</button>
      </form>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>{{ __('الموظف') }}</th>
            <th>{{ __('القسم') }}</th>
            <th>{{ __('موقع العمل') }}</th>
            <th>{{ __('أنواع الإجازات') }}</th>
            <th>{{ __('إجمالي الرصيد (يوم)') }}</th>
            <th>{{ __('المستخدم (يوم)') }}</th>
            <th>{{ __('المرحّل (يوم)') }}</th>
            <th>{{ __('إجراءات') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($balances as $balance)
            @php($dailyHours = max(1, (float) ($balance->employee?->daily_hours ?? 8)))
            <tr>
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($balance->employee?->full_name_ar ?? __('م'), 0, 1) }}</span>
                  <div>
                    <div class="p-name"><a href="{{ route('admin.leave-balances.show', $balance->employee_id) }}">{{ $balance->employee?->full_name_ar }}</a></div>
                    <div class="p-meta mono">{{ $balance->employee?->employee_number }}</div>
                  </div>
                </div>
              </td>
              <td class="small">{{ $balance->employee?->department?->name_ar ?? '—' }}</td>
              <td class="small">{{ $balance->employee?->workLocation?->name_ar ?? '—' }}</td>
              <td class="num">{{ $balance->types_count }}</td>
              <td class="num"><b>{{ number_format($balance->balance_minutes / 60 / $dailyHours, 2) }}</b></td>
              <td class="num">{{ number_format($balance->used_minutes / 60 / $dailyHours, 2) }}</td>
              <td class="num">{{ number_format($balance->carried_minutes / 60 / $dailyHours, 2) }}</td>
              <td>
                <div class="table-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.leave-balances.show', $balance->employee_id) }}">{{ __('عرض التفاصيل') }}</a>
                  <a class="btn btn-outline btn-sm" href="{{ route('admin.leave-balances.charge.form', ['employee' => $balance->employee_id]) }}">{{ __('شحن / خصم') }}</a>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد أرصدة.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $balances])
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('سجل حركات الأرصدة') }}</div>
        <div class="card-sub">{{ __('آخر 10 عمليات') }}</div>
      </div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th>{{ __('الموظف') }}</th><th>{{ __('النوع') }}</th><th>{{ __('العملية') }}</th><th>{{ __('الكمية') }}</th><th>{{ __('قبل (س)') }}</th><th>{{ __('بعد (س)') }}</th><th>{{ __('السبب') }}</th><th>{{ __('المنفّذ') }}</th><th>{{ __('التاريخ') }}</th></tr>
        </thead>
        <tbody>
          @forelse ($transactions as $tx)
            <tr>
              <td class="small"><a href="{{ route('admin.leave-balances.show', $tx->employee_id) }}">{{ $tx->employee?->full_name_ar }}</a></td>
              <td class="small">{{ $tx->leaveType?->name_ar }}</td>
              <td><span class="badge {{ in_array($tx->type->value, ['add', 'accrual'], true) ? 'b-success' : ($tx->type->value === 'deduct' ? 'b-danger' : 'b-info') }}">{{ $tx->type->getLabel() }}</span></td>
              <td class="num">{{ rtrim(rtrim(number_format((float) $tx->quantity, 2), '0'), '.') }} {{ ['days' => __('يوم'), 'hours' => __('ساعة'), 'half_day' => __('نصف يوم')][$tx->unit->value] ?? '' }}</td>
              <td class="num">{{ number_format($tx->balance_before_minutes / 60, 1) }}</td>
              <td class="num">{{ number_format($tx->balance_after_minutes / 60, 1) }}</td>
              <td class="small">{{ $tx->reason }}</td>
              <td class="small">{{ $tx->createdBy?->name ?? __('النظام') }}</td>
              <td class="num small">{{ $tx->created_at?->format('Y-m-d H:i') }}</td>
            </tr>
          @empty
            <tr><td colspan="9" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد حركات بعد.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
