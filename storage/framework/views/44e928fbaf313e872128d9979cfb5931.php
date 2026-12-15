<?php $__env->startSection('title', __('مسمى وظيفي')); ?>
<?php $__env->startSection('crumb', __('المسميات / عرض')); ?>
<?php $__env->startSection('page', 'departments'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div><h1 class="page-title"><?php echo e($position->title_ar); ?></h1><p class="page-desc mono"><?php echo e($position->code); ?> · <?php echo e($position->department?->name_ar ?? __('بدون قسم')); ?></p></div>
    <div class="page-actions">
      <a class="btn btn-primary" href="<?php echo e(route('admin.job-positions.edit', $position)); ?>"><?php echo e(__('تعديل')); ?></a>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.job-positions.index')); ?>"><?php echo e(__('رجوع')); ?></a>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><div class="card-title"><?php echo e(__('الموظفون في هذا المسمى (')); ?><?php echo e($employees->count()); ?>)</div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('الموقع')); ?></th><th><?php echo e(__('الحالة')); ?></th><th></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td><div class="person"><span class="avatar"><?php echo e(mb_substr($employee->full_name_ar, 0, 1)); ?></span><div><div class="p-name"><?php echo e($employee->full_name_ar); ?></div><div class="p-meta mono"><?php echo e($employee->employee_number); ?></div></div></div></td>
              <td class="small"><?php echo e($employee->workLocation?->name_ar ?? '—'); ?></td>
              <td class="small"><?php echo e($employee->status->getLabel()); ?></td>
              <td><a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.employees.show', $employee)); ?>"><?php echo e(__('عرض')); ?></a></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="4" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا يوجد موظفون بهذا المسمى.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/job-positions/show.blade.php ENDPATH**/ ?>