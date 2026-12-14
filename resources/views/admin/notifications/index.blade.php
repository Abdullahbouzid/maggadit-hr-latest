@extends('admin.layout')

@section('title', __('الإشعارات'))
@section('crumb', __('الإشعارات'))
@section('page', 'notifications')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('الإشعارات') }}</h1>
      <p class="page-desc">{{ $unread }} {{ __('إشعار غير مقروء · تُرسل تلقائياً عند الحضور والانصراف وطلبات الإجازة وحركات الأرصدة') }}</p>
    </div>
    <div class="page-actions">
      <a class="btn {{ request('unread') ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.notifications.index', ['unread' => 1]) }}">{{ __('غير المقروءة') }}</a>
      <a class="btn {{ request('unread') ? 'btn-outline' : 'btn-primary' }}" href="{{ route('admin.notifications.index') }}">{{ __('الكل') }}</a>
    </div>
  </div>

  <div class="card">
    <div class="card-body">
      @forelse ($notifications as $notification)
        @php($data = $notification->data ?? [])
        <div class="row between" style="padding:14px 0;border-bottom:1px solid var(--line);gap:14px">
          <div class="row" style="gap:12px;align-items:flex-start">
            <div class="stat-icon {{ $notification->read_at ? '' : 'green' }}" style="width:36px;height:36px">
              <svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-bell"></use></svg>
            </div>
            <div>
              <div class="p-name" style="font-size:13.5px">{{ $data['title'] ?? __('إشعار') }}</div>
              <div class="small muted">{{ $data['body'] ?? '' }}</div>
            </div>
          </div>
          <div class="small muted num">{{ $notification->created_at?->format('Y-m-d H:i') }}</div>
        </div>
      @empty
        <div class="empty">{{ __('لا توجد إشعارات.') }}</div>
      @endforelse
    </div>
    @include('admin.partials.pagination', ['paginator' => $notifications])
  </div>
@endsection
