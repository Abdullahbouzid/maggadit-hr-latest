<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>" dir="<?php echo e(app()->getLocale() === 'ar' ? 'rtl' : 'ltr'); ?>" data-theme="<?php echo e(request()->cookie('theme', 'light') === 'dark' ? 'dark' : 'light'); ?>">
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
<link rel="icon" type="image/png" sizes="512x512" href="<?php echo e(asset('ui/assets/app-icon.png')); ?>">
<link rel="apple-touch-icon" href="<?php echo e(asset('ui/assets/app-icon.png')); ?>">
<meta name="theme-color" content="#6B1FBF">
<title><?php echo $__env->yieldContent('title', __('لوحة التحكم')); ?> — Maggadit HR</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo e(asset('ui/assets/app.css')); ?>?v=<?php echo e(filemtime(public_path('ui/assets/app.css'))); ?>">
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
</style>
<?php echo $__env->yieldPushContent('head'); ?>
</head>
<body data-page="<?php echo $__env->yieldContent('page', ''); ?>">
<div class="app">
  <aside class="sidebar">
    <a class="brand" href="<?php echo e(route('admin.dashboard')); ?>">
      <img class="brand-logo" src="<?php echo e(asset('ui/assets/logo-mark-white.png')); ?>" alt="Maggadit">
      <div>
        <div class="brand-name">Maggadit HR</div>
        <div class="brand-sub"><?php echo e(__('ماغاديت للصناعات الغذائية')); ?></div>
      </div>
    </a>
    <nav class="nav">
      <div class="nav-label"><?php echo e(__('الرئيسية')); ?></div>
      <a class="nav-item <?php echo e(request()->routeIs('admin.dashboard') ? 'active' : ''); ?>" href="<?php echo e(route('admin.dashboard')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-home"></use></svg><span><?php echo e(__('لوحة التحكم')); ?></span>
      </a>

      <div class="nav-label"><?php echo e(__('الموظفون')); ?></div>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('employees.view')): ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('employees.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.employees.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.employees.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-users"></use></svg><span><?php echo e(__('الموظفون')); ?></span>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($navEmployeeCount ?? 0) > 0): ?><span class="nav-badge"><?php echo e($navEmployeeCount); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('departments.view')): ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('departments.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.departments.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.departments.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-layers"></use></svg><span><?php echo e(__('الأقسام والمسميات')); ?></span>
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('work-schedules.view')): ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('work-schedules.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.schedules.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.schedules.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-clock"></use></svg>
        <?php echo e(__('جداول وأنواع الدوام')); ?>

      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('employees.transfer')): ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('employees.transfer')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.transfers.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.transfers.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-arrow-left"></use></svg><span><?php echo e(__('التنقلات بين المواقع')); ?></span>
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <div class="nav-label"><?php echo e(__('الحضور والانصراف')); ?></div>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('attendance.view')): ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('attendance.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.attendance.index') ? 'active' : ''); ?>" href="<?php echo e(route('admin.attendance.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-clock"></use></svg><span><?php echo e(__('سجلات الحضور')); ?></span>
      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('attendance.review')): ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('attendance.review')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.attendance.review') ? 'active' : ''); ?>" href="<?php echo e(route('admin.attendance.review')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-shield-check"></use></svg><span><?php echo e(__('مراجعة المحاولات')); ?></span>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($navRejectedCount ?? 0) > 0): ?><span class="nav-badge amber"><?php echo e($navRejectedCount); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <div class="nav-label"><?php echo e(__('الإجازات')); ?></div>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-requests.view')): ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-requests.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.leave-requests.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.leave-requests.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-calendar-check"></use></svg><span><?php echo e(__('طلبات الإجازات')); ?></span>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($navPendingLeaves ?? 0) > 0): ?><span class="nav-badge amber"><?php echo e($navPendingLeaves); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-balances.view')): ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-balances.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.leave-balances.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.leave-balances.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-wallet"></use></svg><span><?php echo e(__('أرصدة الإجازات')); ?></span>
      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-types.view')): ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-types.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.leave-types.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.leave-types.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-list"></use></svg><span><?php echo e(__('أنواع الإجازات')); ?></span>
      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('holidays.view')): ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('holidays.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.holidays.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.holidays.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-calendar"></use></svg><span><?php echo e(__('العطلات الرسمية')); ?></span>
      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('announcements.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.announcements.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.announcements.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-send"></use></svg><span><?php echo e(__('الإعلانات')); ?></span>
      </a>
      <?php endif; ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('announcements.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.announcements.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.announcements.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-send"></use></svg><span><?php echo e(__('الإعلانات')); ?></span>
      </a>
      <?php endif; ?>

      <div class="nav-label"><?php echo e(__('العمليات')); ?></div>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('work-locations.view')): ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('work-locations.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.locations.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.locations.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-map-pin"></use></svg><span><?php echo e(__('مواقع العمل')); ?></span>
      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('reports.view')): ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('reports.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.reports.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.reports.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-chart"></use></svg><span><?php echo e(__('مركز التقارير')); ?></span>
      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('notifications.view')): ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('notifications.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.notifications.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.notifications.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-bell"></use></svg><span><?php echo e(__('الإشعارات')); ?></span>
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <div class="nav-label"><?php echo e(__('النظام')); ?></div>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('users.view')): ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('users.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.users.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.users.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-shield"></use></svg><span><?php echo e(__('المستخدمون والأدوار')); ?></span>
      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('audit.view')): ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('audit.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.audit.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.audit.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-list"></use></svg><span><?php echo e(__('سجل التدقيق')); ?></span>
      </a>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.view')): ?>
      <?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.view')): ?>
      <a class="nav-item <?php echo e(request()->routeIs('admin.settings.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.settings.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-settings"></use></svg><span><?php echo e(__('إعدادات النظام')); ?></span>
      </a>
      <?php endif; ?>
      <?php endif; ?>
    </nav>
    <div class="sidebar-foot">
      <div class="user-chip">
        <div class="avatar" style="background:rgba(255,255,255,.14);color:#fff;border-color:transparent"><?php echo e(mb_substr(auth()->user()?->name ?? __('م'), 0, 1)); ?></div>
        <div>
          <div class="u-name"><?php echo e(auth()->user()?->name); ?></div>
          <div class="u-role"><?php echo e(__('ui.roles.'.(auth()->user()?->getRoleNames()->first() ?? 'employee'))); ?></div>
        </div>
      </div>
      <form method="POST" action="<?php echo e(route('admin.logout')); ?>" class="mt-8">
        <?php echo csrf_field(); ?>
        <button class="btn btn-ghost btn-block btn-sm" type="submit"><?php echo e(__('تسجيل الخروج')); ?></button>
      </form>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <div class="crumbs">
        <span class="muted">Maggadit HR</span>
        <span class="muted">/</span>
        <span><?php echo $__env->yieldContent('crumb', __('لوحة التحكم')); ?></span>
      </div>
      <div class="row" style="gap:10px;align-items:center">
        <form method="GET" action="<?php echo e(route('admin.employees.index')); ?>" class="topbar-search">
          <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-search"></use></svg>
          <input class="input" type="search" name="q" placeholder="<?php echo e(__('بحث عن موظف، رقم وظيفي، موقع…')); ?>" value="<?php echo e(request('q')); ?>">
          <kbd>⌘K</kbd>
        </form>
        <a class="btn btn-ghost btn-icon" href="<?php echo e(route('admin.audit.index')); ?>" title="<?php echo e(__('سجل النشاط')); ?>">
          <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-history"></use></svg>
        </a>
        <a class="btn btn-ghost btn-icon" href="<?php echo e(route('admin.notifications.index')); ?>" title="<?php echo e(__('الإشعارات')); ?>">
          <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-bell"></use></svg>
        </a>
        <button class="icon-btn theme-toggle" type="button" id="theme-toggle" title="<?php echo e(__('ui.theme.toggle')); ?>" aria-label="<?php echo e(__('ui.theme.toggle')); ?>">
          <svg class="i i-sun"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-sun"></use></svg>
          <svg class="i i-moon"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-moon"></use></svg>
        </button>
        <a class="lang-pill" href="<?php echo e(route('locale.switch', app()->getLocale() === 'ar' ? 'en' : 'ar')); ?>" title="<?php echo e(__('ui.language.title')); ?>">
          <svg class="i i-sm"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-globe"></use></svg>
          <b><?php echo e(app()->getLocale() === 'ar' ? 'AR' : 'EN'); ?></b><span>/ <?php echo e(__('ui.language.switch')); ?></span>
        </a>
        </span>
        <span class="avatar"><?php echo e(mb_substr(auth()->user()?->name ?? __('م'), 0, 1)); ?></span>
      </div>
    </header>

    <main class="content">
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('status')): ?>
        <div class="alert alert-success"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-check-circle"></use></svg> <?php echo e(session('status')); ?></div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?>
        <div class="alert alert-danger" style="align-items:flex-start">
          <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-x-circle"></use></svg>
          <div>
            <div><?php echo e(__('تعذّر الحفظ، يرجى تصحيح ما يلي:')); ?></div>
            <ul style="margin:6px 0 0; padding-inline-start:18px; font-weight:500; line-height:1.9">
              <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </ul>
          </div>
        </div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

      <?php echo $__env->yieldContent('content'); ?>
    </main>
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
  document.querySelectorAll('form[data-confirm]').forEach(function (el) {
    el.addEventListener('submit', function (e) {
      if (! confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  // Block submit until every required field is filled; mark and name the missing ones.
  (function () {
    var MSG_REQUIRED = <?php echo json_encode(__('هذا الحقل مطلوب'), 15, 512) ?>;
    var MSG_INVALID = <?php echo json_encode(__('القيمة المدخلة غير صحيحة'), 15, 512) ?>;
    var MSG_SUMMARY = <?php echo json_encode(__('تعذّر الحفظ، الحقول التالية مطلوبة:'), 15, 512) ?>;
    var MSG_RANGE = <?php echo json_encode(__('القيمة خارج النطاق المسموح'), 15, 512) ?>;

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
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/layout.blade.php ENDPATH**/ ?>