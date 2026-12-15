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
      @can('notifications.delete')
        @include('admin.partials.delete-form', [
          'action' => route('admin.notifications.clear'),
          'confirm' => __('حذف كل الإشعارات المقروءة؟'),
          'label' => __('حذف المقروءة'),
          'buttonClass' => 'btn btn-outline is-danger',
        ])
        @include('admin.partials.delete-form', [
          'action' => route('admin.notifications.clear', ['all' => 1]),
          'confirm' => __('حذف جميع الإشعارات؟ لا يمكن التراجع.'),
          'label' => __('حذف الكل'),
          'buttonClass' => 'btn btn-outline is-danger',
        ])
      @endcan
    </div>
  </div>

  @if ($announcements->isNotEmpty())
    <div class="card mb-16">
      <div class="card-head">
        <div class="card-title">{{ __('إعلانات الإجازات') }}</div>
        <div class="right">
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.announcements.index') }}">{{ __('كل الإعلانات') }}</a>
        </div>
      </div>
      <div class="card-body" style="display:grid;gap:10px">
        @foreach ($announcements as $item)
          <a class="announce-card is-pinned" href="{{ route('admin.announcements.show', $item) }}">
            <div class="stat-icon {{ $item->as_holiday ? 'amber' : 'green' }}" style="width:36px;height:36px">
              <svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-calendar-check"></use></svg>
            </div>
            <div style="flex:1;min-width:0">
              <div class="p-name">{{ $item->title }}</div>
              <div class="small muted">
                {{ $item->start_date->format('Y-m-d') }} → {{ $item->end_date->format('Y-m-d') }}
                · {{ $item->daysCount() }} {{ __('يوم') }} · {{ $item->targetLabel() }}
              </div>
            </div>
            <span class="badge b-info">{{ $item->leaveType?->name_ar ?: __('إعلان') }}</span>
          </a>
        @endforeach
      </div>
    </div>
  @endif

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
          <div class="row" style="gap:12px;align-items:center">
            <div class="small muted num">{{ $notification->created_at?->format('Y-m-d H:i') }}</div>
            @can('notifications.delete')
              @include('admin.partials.delete-form', [
                'action' => route('admin.notifications.destroy', $notification->id),
                'confirm' => __('حذف هذا الإشعار؟'),
              ])
            @endcan
          </div>
        </div>
      @empty
        <div class="empty">{{ __('لا توجد إشعارات.') }}</div>
      @endforelse
    </div>
    @include('admin.partials.pagination', ['paginator' => $notifications])
  </div>
@endsection
