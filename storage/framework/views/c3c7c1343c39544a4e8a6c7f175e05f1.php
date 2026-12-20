<?php $__env->startSection('title', __('تعديل موظف')); ?>
<?php $__env->startSection('crumb', __('الموظفون / تعديل')); ?>
<?php $__env->startSection('page', 'employees'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('تعديل:')); ?> <?php echo e($employee->full_name_ar); ?></h1>
      <p class="page-desc mono"><?php echo e($employee->employee_number); ?> · <?php echo e($employee->jobPosition?->title_ar ?? __('بدون مسمى')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.employees.show', $employee)); ?>"><?php echo e(__('عرض الملف')); ?></a>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.employees.index')); ?>"><?php echo e(__('رجوع للقائمة')); ?></a>
    </div>
  </div>

  <div class="card" style="max-width:1100px">
    <div class="card-body">
      <?php echo $__env->make('admin.employees._form', ['employee' => $employee], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/employees/edit.blade.php ENDPATH**/ ?>