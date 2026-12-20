<?php $__env->startSection('title', __('التنقلات بين المواقع')); ?>
<?php $__env->startSection('crumb', __('التنقلات بين المواقع')); ?>
<?php $__env->startSection('page', 'transfers'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('التنقلات بين المواقع')); ?></h1>
      <p class="page-desc"><?php echo e($transfers->total()); ?> <?php echo e(__('تنقل مسجّل · يُحفظ سجل كل نقل مع الموقع السابق والجديد والسبب')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.employees.index')); ?>"><?php echo e(__('الموظفون')); ?></a>
      <a class="btn btn-outline" href="<?php echo e(route('admin.transfers.locations')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-map-pin"></use></svg> <?php echo e(__('مواقع متعددة')); ?>

      </a>
      <a class="btn btn-primary" href="<?php echo e(route('admin.transfers.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('نقل موظف')); ?>

      </a>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('من موقع')); ?></th><th><?php echo e(__('إلى موقع')); ?></th><th><?php echo e(__('تاريخ النقل')); ?></th><th><?php echo e(__('السبب')); ?></th><th></th></tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $transfers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transfer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar"><?php echo e(mb_substr($transfer->employee?->full_name_ar ?? __('م'), 0, 1)); ?></span>
                  <div>
                    <div class="p-name"><?php echo e($transfer->employee?->full_name_ar); ?></div>
                    <div class="p-meta mono"><?php echo e($transfer->employee?->employee_number); ?></div>
                  </div>
                </div>
              </td>
              <td class="small"><?php echo e($transfer->fromLocation?->name_ar ?? '—'); ?></td>
              <td class="small"><b><?php echo e($transfer->toLocation?->name_ar ?? '—'); ?></b></td>
              <td class="num small"><?php echo e($transfer->transferred_at?->format('Y-m-d')); ?></td>
              <td class="small"><?php echo e($transfer->reason ?? '—'); ?></td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.transfers.show', $transfer)); ?>"><?php echo e(__('عرض')); ?></a>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('employees.transfer')): ?>
                  <?php echo $__env->make('admin.partials.delete-form', [
                    'action' => route('admin.transfers.destroy', $transfer),
                    'confirm' => __('حذف سجل نقل الموظف').' '.$transfer->employee?->full_name_ar.'؟ سيتم إرجاع موقعه السابق.',
                  ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="6" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد تنقلات مسجّلة.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php echo $__env->make('admin.partials.pagination', ['paginator' => $transfers], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/transfers/index.blade.php ENDPATH**/ ?>