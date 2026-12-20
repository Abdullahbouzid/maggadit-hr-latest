<?php $__env->startSection('title', __('تعديل مستخدم')); ?>
<?php $__env->startSection('crumb', __('المستخدمون / تعديل')); ?>
<?php $__env->startSection('page', 'roles'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div><h1 class="page-title"><?php echo e(__('تعديل:')); ?> <?php echo e($user->name); ?></h1><p class="page-desc mono"><?php echo e($user->email); ?></p></div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.users.show', $user)); ?>"><?php echo e(__('عرض المستخدم')); ?></a>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.users.index')); ?>"><?php echo e(__('رجوع')); ?></a>
    </div>
  </div>
  <div class="card" style="max-width:1000px"><div class="card-body">
    <?php echo $__env->make('admin.users._form', ['user' => $user], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/users/edit.blade.php ENDPATH**/ ?>