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

  <div class="card mb-16">
    <div class="card-head">
      <div class="card-title">{{ __('إشعارات FCM الخارجية') }}</div>
      <div class="right">
        <span class="badge {{ $fcmConfigured ? 'b-success' : 'b-warning' }}">{{ $fcmConfigured ? __('مُهيّأ') : __('غير مُهيّأ') }}</span>
        <span class="badge b-neutral no-dot">{{ $deviceTokensCount }} {{ __('جهاز مسجّل') }}</span>
      </div>
    </div>
    <div class="card-body">
      @if (! $fcmConfigured)
        <div class="note warn mb-16">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-alert"></use></svg>
          <div>{{ __('إشعارات FCM الخارجية غير مُهيّأة. أضف مفتاح خدمة Firebase (Service Account) لتصل الإشعارات إلى الهواتف. الإشعارات الداخلية تعمل حالياً.') }}</div>
        </div>
      @endif
      @if ($deviceTokensCount > 0)
        <div class="row wrap mb-16" style="gap:8px">
          @foreach ($deviceTokens as $deviceToken)
            <span class="badge b-neutral no-dot">{{ $deviceToken->user?->name ?? '—' }} · {{ $deviceToken->platform }} · {{ $deviceToken->last_seen_at?->format('Y-m-d H:i') ?? '—' }}</span>
          @endforeach
        </div>
      @else
        <div class="small muted mb-16">{{ __('لا توجد أجهزة مسجّلة بعد. سجّل الدخول من تطبيق الهاتف واسمح بالإشعارات ليسجّل التطبيق توكن الجهاز تلقائياً.') }}</div>
      @endif
      @can('settings.manage')
        <form method="POST" action="{{ route('admin.notifications.fcm') }}" data-confirm="{{ __('حفظ مفتاح خدمة FCM؟') }}">
          @csrf
          <div class="field">
            <label>{{ __('مفتاح خدمة Firebase (Service Account JSON)') }}</label>
            <textarea class="input" name="service_account" rows="4" required placeholder='{"type":"service_account","project_id":"...","private_key":"..."}' style="font-family:monospace;direction:ltr;text-align:left"></textarea>
            <div class="sub">{{ __('من Firebase Console ← إعدادات المشروع ← حسابات الخدمة ← إنشاء مفتاح خاص جديد، ثم الصق محتوى الملف هنا. يُحفظ المفتاح في تخزين خاص خارج مجلد public.') }}</div>
          </div>
          <button class="btn btn-primary mt-8" type="submit">{{ __('حفظ بيانات FCM') }}</button>
        </form>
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
    @can('notifications.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-notifications',
        'action' => route('admin.notifications.bulk-destroy'),
        'selectedLabel' => __('إشعار محدد'),
        'confirm' => __('حذف الإشعارات المحددة؟ لا يمكن التراجع.'),
      ])
      <div class="card-head">
        <label class="small" style="display:flex;align-items:center;gap:8px;cursor:pointer">
          <input type="checkbox" class="js-bulk-all" form="bulk-notifications" aria-label="{{ __('تحديد الكل') }}">
          {{ __('تحديد الكل') }}
        </label>
      </div>
    @endcan
    <div class="card-body">
      @forelse ($notifications as $notification)
        @php($data = $notification->data ?? [])
        <div class="row between" style="padding:14px 0;border-bottom:1px solid var(--line);gap:14px">
          <div class="row" style="gap:12px;align-items:flex-start">
            @can('notifications.delete')
              <input type="checkbox" class="js-bulk-check" name="ids[]" value="{{ $notification->id }}" form="bulk-notifications" aria-label="{{ __('تحديد') }}" style="width:16px;height:16px;margin-top:10px;accent-color:var(--brand-500)">
            @endcan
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
