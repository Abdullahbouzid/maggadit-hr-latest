<?php $__env->startSection('title', __('قسم جديد')); ?>
<?php $__env->startSection('crumb', __('الأقسام / إضافة')); ?>
<?php $__env->startSection('page', 'departments'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div><h1 class="page-title"><?php echo e(__('إضافة قسم جديد')); ?></h1><p class="page-desc"><?php echo e(__('يظهر القسم في الهيكل التنظيمي مباشرة بعد الحفظ.')); ?></p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="<?php echo e(route('admin.departments.index')); ?>"><?php echo e(__('رجوع للهيكل')); ?></a></div>
  </div>
  <div class="card form-card" style="max-width:900px"><div class="card-body">
    <?php echo $__env->make('admin.departments._form', ['department' => null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/departments/create.blade.php ENDPATH**/ ?>