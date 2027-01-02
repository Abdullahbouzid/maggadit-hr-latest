<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-theme="{{ request()->cookie('theme', 'light') === 'dark' ? 'dark' : 'light' }}">
<head>
<meta charset="UTF-8">
<script>
  (function () {
    try {
      var stored = localStorage.getItem('maggadit-theme');
      if (stored === 'dark' || stored === 'light') document.documentElement.dataset.theme = stored;
    } catch (e) {}
  })();
</script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" sizes="512x512" href="{{ asset('ui/assets/app-icon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('ui/assets/app-icon.png') }}">
<meta name="theme-color" content="#6B1FBF">
<title>@yield('title', __('لوحة التحكم')) — Maggadit Attendance</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('ui/assets/app.css') }}?v={{ filemtime(public_path('ui/assets/app.css')) }}">
<style>
  .alert { display:flex; gap:10px; align-items:center; padding:12px 16px; border-radius:12px; font-size:13px; font-weight:600; margin-bottom:16px; }
  .alert-success { background:#E8F7F1; color:#12724F; border:1px solid #BFE8D8; }
  .alert-danger { background:#FDEDEE; color:#A32B35; border:1px solid #F6C9CD; }
  .pager { display:flex; align-items:center; justify-content:space-between; padding:14px 18px; border-top:1px solid var(--line); font-size:12.5px; color:var(--ink-500); }
  .pager-links { display:flex; gap:6px; }
  .pager-links a, .pager-links span { min-width:32px; height:32px; display:grid; place-items:center; border-radius:8px; border:1px solid var(--line); color:var(--ink-600); font-weight:600; padding:0 8px; }
  .pager-links .is-active { background:var(--brand-500); border-color:var(--brand-500); color:#fff; }
  .pager-links .disabled { opacity:.4; }
  .table-actions { display:flex; gap:6px; }
  .inline-form { display:inline; }
  .form-grid.two { display:grid; grid-template-columns:repeat(2,1fr); gap:14px; }
  .form-grid.three { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
  @media (max-width:900px){ .form-grid.two,.form-grid.three{grid-template-columns:1fr} }
  .lang-pill { display:inline-flex; align-items:center; gap:6px; height:40px; padding:0 12px; border-radius:11px;
    border:1px solid var(--line); background:#fff; font-family:var(--font-en); font-size:12px; color:var(--ink-400); }
  .lang-pill b { color:var(--brand-600); font-weight:700; }
  .lang-pill .i { width:15px; height:15px; color:var(--ink-400); }
  .modal-backdrop[hidden] { display:none; }
  .confirm-modal .modal-head { align-items:center; }
  .confirm-modal .modal-head .stat-icon { width:38px; height:38px; border-radius:12px; display:grid; place-items:center; background:var(--danger-100,#FDEDEE); color:#C13742; flex:none; }
  .confirm-modal .modal-head .card-title { margin:0; }
  .bulk-bar .bulk-count { display:flex; align-items:center; gap:8px; font-weight:700; font-size:13px; color:var(--brand-700); }
  th .js-bulk-all, td .js-bulk-check { width:16px; height:16px; accent-color:var(--brand-500); cursor:pointer; }
</style>
@stack('head')
</head>
<body data-page="@yield('page', '')">
<div class="app">
  <aside class="sidebar">
    <a class="brand" href="{{ route('admin.dashboard') }}">
      <img class="brand-logo" src="{{ asset('ui/assets/logo-mark-white.png') }}" alt="Maggadit">
      <div>
        <div class="brand-name">Maggadit Attendance</div>
        <div class="brand-sub">{{ __('ماغاديت للصناعات الغذائية') }}</div>
      </div>
    </a>
    <nav class="nav">
      <div class="nav-label">{{ __('الرئيسية') }}</div>
      <a class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-home"></use></svg><span>{{ __('لوحة التحكم') }}</span>
      </a>

      <div class="nav-label">{{ __('الموظفون') }}</div>
      @can('employees.view')
      <a class="nav-item {{ request()->routeIs('admin.employees.*') ? 'active' : '' }}" href="{{ route('admin.employees.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-users"></use></svg><span>{{ __('الموظفون') }}</span>
        @if (($navEmployeeCount ?? 0) > 0)<span class="nav-badge">{{ $navEmployeeCount }}</span>@endif
      </a>
      @endcan
      @can('departments.view')
      <a class="nav-item {{ request()->routeIs('admin.departments.*') ? 'active' : '' }}" href="{{ route('admin.departments.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-layers"></use></svg><span>{{ __('الأقسام والمسميات') }}</span>
      </a>
      @endcan

      @can('work-schedules.view')
      <a class="nav-item {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}" href="{{ route('admin.schedules.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-clock"></use></svg>
        {{ __('جداول وأنواع الدوام') }}
      </a>
      @endcan
      @can('employees.transfer')
      <a class="nav-item {{ request()->routeIs('admin.transfers.*') ? 'active' : '' }}" href="{{ route('admin.transfers.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-map-pin"></use></svg><span>{{ __('مواقع الموظفين') }}</span>
      </a>
      @endcan

      <div class="nav-label">{{ __('الحضور والانصراف') }}</div>
      @can('attendance.view')
      <a class="nav-item {{ request()->routeIs('admin.attendance.index') ? 'active' : '' }}" href="{{ route('admin.attendance.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-clock"></use></svg><span>{{ __('سجلات الحضور') }}</span>
      </a>
      @endcan
      @can('attendance.review')
      <a class="nav-item {{ request()->routeIs('admin.attendance.review') ? 'active' : '' }}" href="{{ route('admin.attendance.review') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-shield-check"></use></svg><span>{{ __('مراجعة المحاولات') }}</span>
        @if (($navRejectedCount ?? 0) > 0)<span class="nav-badge amber">{{ $navRejectedCount }}</span>@endif
      </a>
      @endcan
      @can('attendance.approve-checkout')
      <a class="nav-item {{ request()->routeIs('admin.attendance.missed.*') ? 'active' : '' }}" href="{{ route('admin.attendance.missed.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-clock"></use></svg><span>{{ __('انصرافات غير مسجلة') }}</span>
        @if (($navPendingMissed ?? 0) > 0)<span class="nav-badge amber">{{ $navPendingMissed }}</span>@endif
      </a>
      @endcan
      @can('attendance-permissions.view')
      <a class="nav-item {{ request()->routeIs('admin.permissions.*') ? 'active' : '' }}" href="{{ route('admin.permissions.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-badge-check"></use></svg><span>{{ __('الأذونات') }}</span>
        @if (($navPendingPermissions ?? 0) > 0)<span class="nav-badge amber">{{ $navPendingPermissions }}</span>@endif
      </a>
      @endcan

      <div class="nav-label">{{ __('الإجازات') }}</div>
      @can('leave-requests.view')
      <a class="nav-item {{ request()->routeIs('admin.leave-requests.*') ? 'active' : '' }}" href="{{ route('admin.leave-requests.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-calendar-check"></use></svg><span>{{ __('طلبات الإجازات') }}</span>
        @if (($navPendingLeaves ?? 0) > 0)<span class="nav-badge amber">{{ $navPendingLeaves }}</span>@endif
      </a>
      @endcan
      @can('leave-balances.view')
      <a class="nav-item {{ request()->routeIs('admin.leave-balances.*') ? 'active' : '' }}" href="{{ route('admin.leave-balances.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-wallet"></use></svg><span>{{ __('أرصدة الإجازات') }}</span>
      </a>
      @endcan
      @can('leave-types.view')
      <a class="nav-item {{ request()->routeIs('admin.leave-types.*') ? 'active' : '' }}" href="{{ route('admin.leave-types.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-list"></use></svg><span>{{ __('أنواع الإجازات') }}</span>
      </a>
      @endcan
      @can('permission-types.view')
      <a class="nav-item {{ request()->routeIs('admin.permission-types.*') ? 'active' : '' }}" href="{{ route('admin.permission-types.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-key"></use></svg><span>{{ __('أنواع الأذونات') }}</span>
      </a>
      @endcan
      @can('holidays.view')
      <a class="nav-item {{ request()->routeIs('admin.holidays.*') ? 'active' : '' }}" href="{{ route('admin.holidays.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-calendar"></use></svg><span>{{ __('العطلات الرسمية') }}</span>
      </a>
      @endcan
      @can('announcements.view')
      <a class="nav-item {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}" href="{{ route('admin.announcements.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-send"></use></svg><span>{{ __('الإعلانات') }}</span>
      </a>
      @endcan

      <div class="nav-label">{{ __('العمليات') }}</div>
      @can('work-locations.view')
      <a class="nav-item {{ request()->routeIs('admin.locations.*') ? 'active' : '' }}" href="{{ route('admin.locations.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-map-pin"></use></svg><span>{{ __('مواقع العمل') }}</span>
      </a>
      @endcan
      @can('reports.view')
      <a class="nav-item {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-chart"></use></svg><span>{{ __('مركز التقارير') }}</span>
      </a>
      @endcan
      @can('notifications.view')
      <a class="nav-item {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}" href="{{ route('admin.notifications.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-bell"></use></svg><span>{{ __('الإشعارات') }}</span>
      </a>
      @endcan

      <div class="nav-label">{{ __('النظام') }}</div>
      @can('users.view')
      <a class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-shield"></use></svg><span>{{ __('المستخدمون والأدوار') }}</span>
      </a>
      @endcan
      @can('roles.view')
      <a class="nav-item {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-lock"></use></svg><span>{{ __('مصفوفة الصلاحيات') }}</span>
      </a>
      @endcan
      @can('audit.view')
      <a class="nav-item {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}" href="{{ route('admin.audit.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-list"></use></svg><span>{{ __('سجل التدقيق') }}</span>
      </a>
      @endcan
      @can('settings.view')
      <a class="nav-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-settings"></use></svg><span>{{ __('إعدادات النظام') }}</span>
      </a>
      @endcan
    </nav>
    <div class="sidebar-foot">
      <div class="user-chip">
        <div class="avatar" style="background:rgba(255,255,255,.14);color:#fff;border-color:transparent">{{ mb_substr(auth()->user()?->name ?? __('م'), 0, 1) }}</div>
        <div>
          <div class="u-name">{{ auth()->user()?->name }}</div>
          <div class="u-role">{{ __('ui.roles.'.(auth()->user()?->getRoleNames()->first() ?? 'employee')) }}</div>
        </div>
      </div>
      <form method="POST" action="{{ route('admin.logout') }}" class="mt-8">
        @csrf
        <button class="btn btn-ghost btn-block btn-sm" type="submit">{{ __('تسجيل الخروج') }}</button>
      </form>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <div class="crumbs">
        <span class="muted">Maggadit Attendance</span>
        <span class="muted">/</span>
        <span>@yield('crumb', __('لوحة التحكم'))</span>
      </div>
      <div class="row" style="gap:10px;align-items:center">
        <form method="GET" action="{{ route('admin.employees.index') }}" class="topbar-search">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-search"></use></svg>
          <input class="input" type="search" name="q" placeholder="{{ __('بحث عن موظف، رقم وظيفي، موقع…') }}" value="{{ request('q') }}">
          <kbd>⌘K</kbd>
        </form>
        <a class="btn btn-ghost btn-icon" href="{{ route('admin.audit.index') }}" title="{{ __('سجل النشاط') }}">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-history"></use></svg>
        </a>
        <a class="btn btn-ghost btn-icon" href="{{ route('admin.notifications.index') }}" title="{{ __('الإشعارات') }}">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-bell"></use></svg>
        </a>
        <button class="icon-btn theme-toggle" type="button" id="theme-toggle" title="{{ __('ui.theme.toggle') }}" aria-label="{{ __('ui.theme.toggle') }}">
          <svg class="i i-sun"><use href="{{ asset('ui/assets/icons.svg') }}#i-sun"></use></svg>
          <svg class="i i-moon"><use href="{{ asset('ui/assets/icons.svg') }}#i-moon"></use></svg>
        </button>
        <a class="lang-pill" href="{{ route('locale.switch', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" title="{{ __('ui.language.title') }}">
          <svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-globe"></use></svg>
          <b>{{ app()->getLocale() === 'ar' ? 'AR' : 'EN' }}</b><span>/ {{ __('ui.language.switch') }}</span>
        </a>
        </span>
        <span class="avatar">{{ mb_substr(auth()->user()?->name ?? __('م'), 0, 1) }}</span>
      </div>
    </header>

    <main class="content">
      @if (session('status'))
        <div class="alert alert-success"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-check-circle"></use></svg> {{ session('status') }}</div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger" style="align-items:flex-start">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-x-circle"></use></svg>
          <div>
            <div>{{ __('تعذّر الحفظ، يرجى تصحيح ما يلي:') }}</div>
            <ul style="margin:6px 0 0; padding-inline-start:18px; font-weight:500; line-height:1.9">
              @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
          </div>
        </div>
      @endif

      @yield('content')
    </main>
  </div>
</div>
<div class="modal-backdrop" id="confirm-modal" hidden aria-hidden="true">
  <div class="modal confirm-modal" role="alertdialog" aria-modal="true" aria-labelledby="confirm-modal-title" aria-describedby="confirm-modal-message">
    <div class="modal-head">
      <div class="stat-icon"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-alert"></use></svg></div>
      <div class="card-title" id="confirm-modal-title">{{ __('تأكيد الإجراء') }}</div>
    </div>
    <div class="modal-body">
      <p id="confirm-modal-message" class="small" style="line-height:1.9;margin:0;color:var(--ink-600)"></p>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-ghost" id="confirm-modal-cancel">{{ __('إلغاء') }}</button>
      <button type="button" class="btn btn-danger" id="confirm-modal-ok">{{ __('تأكيد') }}</button>
    </div>
  </div>
</div>

<script>
  (function () {
    var root = document.documentElement;
    var btn = document.getElementById('theme-toggle');
    if (btn) btn.addEventListener('click', function () {
      var theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      root.dataset.theme = theme;
      try { localStorage.setItem('maggadit-theme', theme); } catch (e) {}
      document.cookie = 'theme=' + theme + ';path=/;max-age=31536000;samesite=lax';
    });
  })();
  // Styled confirmation popup for deletes and any sensitive action.
  (function () {
    var modal = document.getElementById('confirm-modal');
    if (!modal) return;
    var titleEl = document.getElementById('confirm-modal-title');
    var msgEl = document.getElementById('confirm-modal-message');
    var okBtn = document.getElementById('confirm-modal-ok');
    var cancelBtn = document.getElementById('confirm-modal-cancel');
    var resolver = null;
    var defaults = {
      title: @json(__('تأكيد الإجراء')),
      ok: @json(__('تأكيد')),
      cancel: @json(__('إلغاء'))
    };

    function close(result) {
      modal.hidden = true;
      modal.setAttribute('aria-hidden', 'true');
      var fn = resolver;
      resolver = null;
      if (fn) fn(result);
    }

    function open(message, opts) {
      opts = opts || {};
      titleEl.textContent = opts.title || defaults.title;
      msgEl.textContent = message;
      okBtn.textContent = opts.ok || defaults.ok;
      cancelBtn.textContent = defaults.cancel;
      modal.hidden = false;
      modal.setAttribute('aria-hidden', 'false');
      try { okBtn.focus(); } catch (e) {}
      return new Promise(function (resolve) { resolver = resolve; });
    }

    window.maggaditConfirm = open;
    okBtn.addEventListener('click', function () { close(true); });
    cancelBtn.addEventListener('click', function () { close(false); });
    modal.addEventListener('click', function (e) { if (e.target === modal) close(false); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modal.hidden) close(false);
    });

    document.addEventListener('submit', function (e) {
      var form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      if (form.dataset.confirmBypass === '1') { delete form.dataset.confirmBypass; return; }
      var msg = form.dataset.confirm;
      if (!msg || e.defaultPrevented) return;
      e.preventDefault();
      open(msg, { title: form.dataset.confirmTitle, ok: form.dataset.confirmLabel }).then(function (ok) {
        if (!ok) return;
        form.dataset.confirmBypass = '1';
        if (form.requestSubmit) form.requestSubmit(); else form.submit();
      });
    });

    document.addEventListener('click', function (e) {
      var link = e.target.closest ? e.target.closest('a[data-confirm]') : null;
      if (!link) return;
      e.preventDefault();
      open(link.dataset.confirm, { title: link.dataset.confirmTitle }).then(function (ok) {
        if (ok) window.location.href = link.href;
      });
    });
  })();

  // Multi-select checkboxes + bulk delete toolbar (works across all admin tables).
  (function () {
    function checksFor(formId) {
      return Array.prototype.slice.call(document.querySelectorAll('input.js-bulk-check[form="' + formId + '"]'));
    }
    function refresh(formId) {
      var checks = checksFor(formId);
      var selected = checks.filter(function (c) { return c.checked; }).length;
      var all = document.querySelector('input.js-bulk-all[form="' + formId + '"]');
      var bar = document.querySelector('.js-bulk-bar[data-bulk-form="' + formId + '"]');
      if (bar) {
        bar.hidden = selected === 0;
        var count = bar.querySelector('[data-bulk-count]');
        if (count) count.textContent = selected;
      }
      if (all) {
        all.checked = checks.length > 0 && selected === checks.length;
        all.indeterminate = selected > 0 && selected < checks.length;
      }
    }
    document.addEventListener('change', function (e) {
      var t = e.target;
      if (!t || !t.classList) return;
      if (t.classList.contains('js-bulk-all')) {
        var formId = t.getAttribute('form');
        checksFor(formId).forEach(function (c) { c.checked = t.checked; });
        refresh(formId);
      } else if (t.classList.contains('js-bulk-check')) {
        refresh(t.getAttribute('form'));
      }
    });
    document.addEventListener('click', function (e) {
      var clear = e.target.closest ? e.target.closest('.js-bulk-clear') : null;
      if (!clear) return;
      var bar = clear.closest('.js-bulk-bar');
      if (!bar) return;
      var formId = bar.getAttribute('data-bulk-form');
      checksFor(formId).forEach(function (c) { c.checked = false; });
      refresh(formId);
    });
  })();

  // Block submit until every required field is filled; mark and name the missing ones.
  (function () {
    var MSG_REQUIRED = @json(__('هذا الحقل مطلوب'));
    var MSG_INVALID = @json(__('القيمة المدخلة غير صحيحة'));
    var MSG_SUMMARY = @json(__('تعذّر الحفظ، الحقول التالية مطلوبة:'));
    var MSG_RANGE = @json(__('القيمة خارج النطاق المسموح'));

    function labelOf(el) {
      var field = el.closest('.field');
      var label = (field && field.querySelector('label')) || (el.labels && el.labels[0]);
      var text = label ? label.textContent.replace('*', '').trim() : '';
      return text || el.name || el.id || '';
    }

    function messageFor(el) {
      var v = el.validity || {};
      if (v.valueMissing || (el.type !== 'checkbox' && el.type !== 'radio' && !String(el.value).trim())) return MSG_REQUIRED;
      if (v.rangeUnderflow || v.rangeOverflow) return MSG_RANGE;
      return MSG_INVALID;
    }

    function errorNode(el) {
      var box = el.closest('.field') || el.parentElement;
      if (!box) return null;
      var node = box.querySelector(':scope > .field-error');
      if (!node) {
        node = document.createElement('div');
        node.className = 'field-error';
        box.appendChild(node);
      }
      return node;
    }

    function mark(el, message) {
      el.classList.add('is-invalid');
      el.setAttribute('aria-invalid', 'true');
      var node = errorNode(el);
      if (node) node.textContent = message;
    }

    function clear(el) {
      el.classList.remove('is-invalid');
      el.removeAttribute('aria-invalid');
      var box = el.closest('.field') || el.parentElement;
      var node = box && box.querySelector(':scope > .field-error');
      if (node) node.remove();
    }

    function fields(form) {
      return Array.prototype.filter.call(
        form.querySelectorAll('[required]'),
        function (el) { return el.willValidate; }
      );
    }

    function check(el) {
      if (el.type === 'checkbox' || el.type === 'radio') {
        var group = el.type === 'radio' ? form_of(el).querySelectorAll('[name="' + el.name + '"]') : [el];
        return Array.prototype.some.call(group, function (input) { return input.checked; });
      }
      return el.checkValidity() && String(el.value).trim() !== '';
    }

    function form_of(el) { return el.form || el.closest('form'); }

    function summary(form) {
      var box = form.querySelector(':scope > .form-alert');
      if (!box) {
        box = document.createElement('div');
        box.className = 'alert alert-danger form-alert';
        box.setAttribute('role', 'alert');
        form.insertBefore(box, form.firstElementChild);
      }
      return box;
    }

    function clearSummary(form) {
      var box = form.querySelector(':scope > .form-alert');
      if (box) box.remove();
    }

    function init(form) {
      if (form.dataset.validate === 'off' || form.dataset.validated) return;
      form.dataset.validated = '1';
      form.setAttribute('novalidate', 'novalidate');

      fields(form).forEach(function (el) {
        el.setAttribute('aria-required', 'true');
        var field = el.closest('.field');
        var label = field && field.querySelector('label');
        if (label && !label.querySelector('.req')) {
          var star = document.createElement('span');
          star.className = 'req';
          star.textContent = '*';
          label.appendChild(star);
        }
        var handler = function () {
          if (!check(el)) return;
          clear(el);
          var remaining = fields(form).filter(function (input) { return !check(input); });
          if (!remaining.length) clearSummary(form);
        };
        el.addEventListener('input', handler);
        el.addEventListener('change', handler);
      });

      form.addEventListener('submit', function (e) {
        var missing = fields(form).filter(function (el) { return !check(el); });
        if (!missing.length) { clearSummary(form); return; }
        e.preventDefault();
        missing.forEach(function (el) { mark(el, messageFor(el)); });
        var box = summary(form);
        var names = [];
        missing.forEach(function (el) {
          var name = labelOf(el);
          if (names.indexOf(name) === -1) names.push(name);
        });
        box.textContent = MSG_SUMMARY + ' ' + names.join('، ');
        missing[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        try { missing[0].focus({ preventScroll: true }); } catch (err) {}
      }, true);
    }

    document.querySelectorAll('main.content form').forEach(init);
  })();
</script>
@stack('scripts')
</body>
</html>
