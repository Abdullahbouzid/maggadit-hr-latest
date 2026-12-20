<?php $__env->startSection('title', __('تعديل موقع')); ?>
<?php $__env->startSection('crumb', __('مواقع العمل / تعديل')); ?>
<?php $__env->startSection('page', 'locations'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div><h1 class="page-title"><?php echo e(__('تعديل:')); ?> <?php echo e($location->name_ar); ?></h1><p class="page-desc mono"><?php echo e($location->code); ?></p></div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.locations.show', $location)); ?>"><?php echo e(__('عرض الموقع')); ?></a>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.locations.index')); ?>"><?php echo e(__('رجوع')); ?></a>
    </div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    <?php echo $__env->make('admin.locations._form', ['location' => $location], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/locations/edit.blade.php ENDPATH**/ ?>