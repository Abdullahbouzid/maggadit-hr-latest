<?php $__env->startSection('title', __('إعلان إجازة جديد')); ?>
<?php $__env->startSection('crumb', __('الإعلانات / إضافة')); ?>
<?php $__env->startSection('page', 'announcements'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('إعلان إجازة جديد')); ?></h1>
      <p class="page-desc"><?php echo e(__('يُنشر الإعلان لجميع المستخدمين، ويُسجَّل اليوم كإجازة للموظفين المستهدفين.')); ?></p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="<?php echo e(route('admin.announcements.index')); ?>"><?php echo e(__('رجوع')); ?></a></div>
  </div>
  <div class="card" style="max-width:980px"><div class="card-body">
    <?php echo $__env->make('admin.announcements._form', ['announcement' => null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/announcements/create.blade.php ENDPATH**/ ?>