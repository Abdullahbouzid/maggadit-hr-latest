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
<title><?php echo e(__('تسجيل الدخول — Maggadit Attendance')); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo e(asset('ui/assets/app.css')); ?>?v=<?php echo e(filemtime(public_path('ui/assets/app.css'))); ?>">
<link rel="stylesheet" href="<?php echo e(asset('ui/assets/auth.css')); ?>">
</head>
<body>
<div class="auth">
  <section class="auth-form-side">
    <div class="auth-top">
      <img class="logo-sm" src="<?php echo e(asset('ui/assets/logo-mark-brand.png')); ?>" alt="Maggadit">
      <div>
        <div class="t1">Maggadit Attendance</div>
        <div class="t2"><?php echo e(__('ماغاديت للصناعات الغذائية')); ?></div>
      </div>
      <div class="row" style="gap:8px;align-items:center;margin-inline-start:auto">
        <button class="icon-btn theme-toggle" type="button" id="theme-toggle" title="<?php echo e(__('ui.theme.toggle')); ?>" aria-label="<?php echo e(__('ui.theme.toggle')); ?>">
          <svg class="i i-sun"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-sun"></use></svg>
          <svg class="i i-moon"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-moon"></use></svg>
        </button>
        <a class="lang-switch auth-lang" href="<?php echo e(route('locale.switch', app()->getLocale() === 'ar' ? 'en' : 'ar')); ?>" title="<?php echo e(__('ui.language.title')); ?>">
          <svg class="i i-sm"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-globe"></use></svg>
          <span class="on"><?php echo e(app()->getLocale() === 'ar' ? 'AR' : 'EN'); ?></span><span style="color:var(--ink-300)">/</span><span><?php echo e(__('ui.language.switch')); ?></span>
        </a>
      </div>
    </div>

    <div class="auth-body">
      <div class="auth-card">
        <h1 class="auth-title"><?php echo e(__('تسجيل الدخول')); ?></h1>
        <p class="auth-sub"><?php echo e(__('أدخل بياناتك للوصول إلى لوحة إدارة الموارد البشرية.')); ?></p>

        <form method="POST" action="<?php echo e(route('admin.login.attempt')); ?>">
          <?php echo csrf_field(); ?>
          <div class="field">
            <label for="id"><?php echo e(__('البريد الإلكتروني أو الرقم الوظيفي')); ?></label>
            <div class="input-group">
              <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-user"></use></svg>
              <input class="input" id="id" name="login" type="text" value="<?php echo e(old('login')); ?>" placeholder="<?php echo e(__('name@maggadit.com  أو  EMP-1001')); ?>" required autofocus>
            </div>
          </div>
          <div class="field">
            <label for="pw"><?php echo e(__('كلمة المرور')); ?></label>
            <div class="input-group">
              <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-lock"></use></svg>
              <input class="input" id="pw" name="password" type="password" placeholder="••••••••••" required>
            </div>
          </div>

          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?>
            <div class="alert alert-danger" style="margin-bottom:14px"><?php echo e($errors->first()); ?></div>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

          <div class="auth-row">
            <label><input type="checkbox" name="remember" checked style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('تذكرني لمدة 30 يوماً')); ?></label>
          </div>

          <button type="submit" class="btn btn-primary btn-lg btn-block"><?php echo e(__('دخول إلى لوحة التحكم')); ?>

            <svg class="i flip"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-arrow-left"></use></svg>
          </button>

          <div class="auth-legal"><?php echo e(__('بالدخول فإنك توافق على سياسة الخصوصية وسياسة الاحتفاظ بالبيانات.')); ?></div>
        </form>

        <div class="auth-foot">
          <?php echo e(__('مشكلة في الدخول؟ تواصل مع الدعم الفني ·')); ?>

          <a class="mono" href="mailto:<?php echo e(config('hr.brand.legal_email')); ?>"><?php echo e(config('hr.brand.legal_email')); ?></a>
        </div>
      </div>
    </div>
  </section>

  <aside class="auth-brand-side">
    <div class="brand-lockup">
      <img class="mark" src="<?php echo e(asset('ui/assets/logo-mark-white.png')); ?>" alt="">
      <div class="brand-word">Magga<span>dit</span></div>
      <div class="brand-ar"><?php echo e(__('ماغاديت للصناعات الغذائية')); ?></div>
    </div>

    <div class="brand-tag"><?php echo e(__('إدارة الحضور والإجازات')); ?><br><?php echo e(__('بدقة، من أي مكان.')); ?></div>

    <div class="brand-feats">
      <div class="feat">
        <div class="fi"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-map-pin"></use></svg></div>
        <div><div class="ft"><?php echo e(__('تحقق جغرافي على الخادم')); ?></div><div class="fs"><?php echo e(__('Geofencing دقيق لكل موقع عمل')); ?></div></div>
      </div>
      <div class="feat">
        <div class="fi"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-clock"></use></svg></div>
        <div><div class="ft"><?php echo e(__('احتساب تلقائي للتأخير والإضافي')); ?></div><div class="fs"><?php echo e(__('ورديات ليلية ودوام مرن')); ?></div></div>
      </div>
      <div class="feat">
        <div class="fi"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-wallet"></use></svg></div>
        <div><div class="ft"><?php echo e(__('أرصدة إجازات دقيقة')); ?></div><div class="fs"><?php echo e(__('أيام · ساعات · نصف يوم')); ?></div></div>
      </div>
    </div>

    <div class="brand-foot">
      <span>© 2026 Maggadit for Food Industries</span>
      <span>HR Platform v1.0</span>
    </div>
  </aside>
</div>
<script>
  (function () {
    var root = document.documentElement, btn = document.getElementById('theme-toggle');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      root.dataset.theme = theme;
      try { localStorage.setItem('maggadit-theme', theme); } catch (e) {}
      document.cookie = 'theme=' + theme + ';path=/;max-age=31536000;samesite=lax';
    });
  })();
</script>
</body>
</html>
<?php /**PATH /home/bouzid/Downloads/maggadit-hr-latest/resources/views/admin/auth/login.blade.php ENDPATH**/ ?>