<?php $__env->startSection('title', __('إعدادات النظام')); ?>
<?php $__env->startSection('crumb', __('إعدادات النظام')); ?>
<?php $__env->startSection('page', 'settings'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('إعدادات النظام')); ?></h1>
      <p class="page-desc"><?php echo e(__('القيم الحالية لسياسات الحضور والإجازات والموقع الجغرافي')); ?></p>
    </div>
  </div>

  <div class="grid g2 mb-16">
    <div class="card">
      <div class="card-head"><div class="card-title"><?php echo e(__('إعدادات الحضور')); ?></div></div>
      <div class="card-body">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ($settings['attendance'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <div class="kpi-row">
            <span class="small"><?php echo e($key); ?></span>
            <span class="num small"><b><?php echo e(is_bool($value) ? ($value ? __('مفعّل') : __('معطّل')) : (is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value)); ?></b></span>
          </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title"><?php echo e(__('إعدادات الإجازات')); ?></div></div>
      <div class="card-body">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ($settings['leave'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <div class="kpi-row">
            <span class="small"><?php echo e($key); ?></span>
            <span class="num small"><b><?php echo e(is_bool($value) ? ($value ? __('مفعّل') : __('معطّل')) : (is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value)); ?></b></span>
          </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head"><div class="card-title"><?php echo e(__('بيانات النظام')); ?></div></div>
    <div class="card-body">
      <div class="form-grid three">
        <div class="field"><label><?php echo e(__('اسم المؤسسة')); ?></label><input class="input" value="ماغاديت للصناعات الغذائية" disabled></div>
        <div class="field"><label><?php echo e(__('المنطقة الزمنية')); ?></label><input class="input mono" value="<?php echo e(config('app.timezone')); ?>" disabled></div>
        <div class="field"><label><?php echo e(__('اللغة')); ?></label><input class="input" value="العربية (RTL) / English" disabled></div>
        <div class="field"><label><?php echo e(__('عدد الموظفين')); ?></label><input class="input mono" value="<?php echo e($counts['employees']); ?>" disabled></div>
        <div class="field"><label><?php echo e(__('مواقع العمل')); ?></label><input class="input mono" value="<?php echo e($counts['locations']); ?>" disabled></div>
        <div class="field"><label><?php echo e(__('أنواع الإجازات')); ?></label><input class="input mono" value="<?php echo e($counts['leave_types']); ?>" disabled></div>
        <div class="field"><label><?php echo e(__('العطلات الرسمية')); ?></label><input class="input mono" value="<?php echo e($counts['holidays']); ?>" disabled></div>
        <div class="field"><label><?php echo e(__('سجلات الحضور')); ?></label><input class="input mono" value="<?php echo e($counts['attendance']); ?>" disabled></div>
      </div>
    </div>
  </div>

  <div class="note">
    <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-shield-check"></use></svg>
    <div><?php echo e(__('التحقق الجغرافي يتم على الخادم دائماً، وتوقيت الخادم هو المصدر الرسمي للوقت. أي تعديل يدوي يُسجَّل في سجل التدقيق مع المستخدم المنفّذ والسبب.')); ?></div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/settings/index.blade.php ENDPATH**/ ?>