<?php $__env->startSection('title', __('عطلة رسمية جديدة')); ?>
<?php $__env->startSection('crumb', __('العطلات الرسمية / إضافة')); ?>
<?php $__env->startSection('page', 'holidays'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div><h1 class="page-title"><?php echo e(__('إضافة عطلة رسمية')); ?></h1><p class="page-desc"><?php echo e(__('يمكن ربط العطلة بمواقع محددة أو تطبيقها على كل المواقع.')); ?></p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="<?php echo e(route('admin.holidays.index')); ?>"><?php echo e(__('رجوع')); ?></a></div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    <?php echo $__env->make('admin.holidays._form', ['holiday' => null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/holidays/create.blade.php ENDPATH**/ ?>