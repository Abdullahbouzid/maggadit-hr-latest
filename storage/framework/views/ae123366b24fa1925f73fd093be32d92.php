<?php $__env->startSection('title', __('نوع دوام جديد')); ?>
<?php $__env->startSection('crumb', __('جداول الدوام / نوع جديد')); ?>
<?php $__env->startSection('page', 'schedules'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div><h1 class="page-title"><?php echo e(__('إضافة نوع دوام / وردية')); ?></h1><p class="page-desc"><?php echo e(__('مثال: «صباحي 08:00–16:00» و«مسائي 16:00–00:00» داخل الجدول نفسه.')); ?></p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="<?php echo e(route('admin.schedules.index')); ?>"><?php echo e(__('رجوع')); ?></a></div>
  </div>
  <div class="card form-card" style="max-width:920px"><div class="card-body">
    <?php echo $__env->make('admin.shifts._form', ['shift' => null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/shifts/create.blade.php ENDPATH**/ ?>