@extends('admin.layout')

@section('title', __('سجل التدقيق'))
@section('crumb', __('سجل التدقيق'))
@section('page', 'audit')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('سجل التدقيق') }}</h1>
      <p class="page-desc">{{ $logs->total() }} {{ __('عملية مسجّلة · كل إجراء حساس يُحفظ مع المستخدم والوقت وعنوان IP') }}</p>
    </div>
  </div>

  <form class="card card-body mb-16" method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div class="field" style="flex:1;min-width:220px">
      <label>{{ __('بحث في الوصف') }}</label>
      <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('اسم الموظف أو وصف العملية…') }}">
    </div>
    <div class="field" style="min-width:200px">
      <label>{{ __('نوع العملية') }}</label>
      <select class="input" name="action">
        <option value="">{{ __('الكل') }}</option>
        @foreach ($actions as $action)
          <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
        @endforeach
      </select>
    </div>
    <div class="field" style="min-width:170px">
      <label>{{ __('التاريخ') }}</label>
      <input class="input" type="date" name="date" value="{{ request('date') }}">
    </div>
    <button class="btn btn-primary" type="submit">{{ __('تصفية') }}</button>
  </form>

  <div class="card">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th>{{ __('العملية') }}</th><th>{{ __('الوصف') }}</th><th>{{ __('المستخدم') }}</th><th>IP</th><th>{{ __('الوقت') }}</th></tr>
        </thead>
        <tbody>
          @forelse ($logs as $log)
            <tr>
              <td><span class="badge b-info no-dot mono">{{ $log->action }}</span></td>
              <td>{{ $log->description }}</td>
              <td class="small">{{ $log->user?->name ?? __('النظام') }}</td>
              <td class="num small">{{ $log->ip ?? '—' }}</td>
              <td class="num small">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد عمليات مسجّلة بعد.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $logs])
  </div>
@endsection
