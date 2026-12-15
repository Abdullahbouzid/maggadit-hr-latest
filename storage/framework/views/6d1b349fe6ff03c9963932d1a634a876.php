<?php $__env->startSection('title', __('نوع إجازة جديد')); ?>
<?php $__env->startSection('crumb', __('أنواع الإجازات / إضافة')); ?>
<?php $__env->startSection('page', 'leave-types'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div><h1 class="page-title"><?php echo e(__('إضافة نوع إجازة')); ?></h1><p class="page-desc"><?php echo e(__('الإعدادات تُطبَّق على حساب الأيام والترحيل والاعتماد.')); ?></p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="<?php echo e(route('admin.leave-types.index')); ?>"><?php echo e(__('رجوع')); ?></a></div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    <?php echo $__env->make('admin.leave-types._form', ['leaveType' => null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/leave-types/create.blade.php ENDPATH**/ ?>