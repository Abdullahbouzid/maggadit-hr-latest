<?php $__env->startSection('title', __('العطلات الرسمية')); ?>
<?php $__env->startSection('crumb', __('العطلات الرسمية')); ?>
<?php $__env->startSection('page', 'holidays'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('العطلات الرسمية')); ?></h1>
      <p class="page-desc"><?php echo e($holidays->count()); ?> <?php echo e(__('عطلة مسجّلة · تُستثنى تلقائياً من حساب أيام الإجازة حسب إعدادات النوع')); ?></p>
      <div class="page-actions">
      <a class="btn btn-primary" href="<?php echo e(route('admin.holidays.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('عطلة جديدة')); ?>

      </a>
    </div>
  </div>
  </div>

  <div class="card mb-16">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th><?php echo e(__('العطلة')); ?></th><th><?php echo e(__('النوع')); ?></th><th><?php echo e(__('من')); ?></th><th><?php echo e(__('إلى')); ?></th><th><?php echo e(__('كل المواقع')); ?></th><th><?php echo e(__('المواقع')); ?></th><th><?php echo e(__('سنوي')); ?></th><th><?php echo e(__('مفعّلة')); ?></th><th><?php echo e(__('إجراءات')); ?></th></tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $holidays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $holiday): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td><b><?php echo e($holiday->name_ar); ?></b><div class="sub"><?php echo e($holiday->name_en); ?></div></td>
              <td>
                <span class="badge <?php echo e(['public' => 'b-info', 'religious' => 'b-success', 'national' => 'b-warning', 'company' => 'b-neutral'][$holiday->type] ?? 'b-neutral'); ?>">
                  <?php echo e(['public' => __('رسمية'), 'religious' => __('دينية'), 'national' => __('وطنية'), 'company' => __('الشركة')][$holiday->type] ?? $holiday->type); ?>

                </span>
              </td>
              <td class="num"><?php echo e($holiday->start_date?->format('Y-m-d')); ?></td>
              <td class="num"><?php echo e($holiday->end_date?->format('Y-m-d')); ?></td>
              <td class="small"><?php echo e($holiday->applies_to_all_locations ? __('نعم') : __('لا')); ?></td>
              <td class="small"><?php echo e($holiday->workLocations->pluck('name_ar')->join(__('، ')) ?: '—'); ?></td>
              <td class="small"><?php echo e($holiday->repeats_annually ? __('نعم') : __('لا')); ?></td>
              <td class="small"><?php echo e($holiday->is_active ? __('نعم') : __('لا')); ?></td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.holidays.show', $holiday)); ?>"><?php echo e(__('عرض')); ?></a>
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.holidays.edit', $holiday)); ?>"><?php echo e(__('تعديل')); ?></a>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('holidays.delete')): ?>
                  <?php echo $__env->make('admin.partials.delete-form', [
                    'action' => route('admin.holidays.destroy', $holiday),
                    'confirm' => __('حذف العطلة الرسمية').' '.$holiday->name_ar.'؟',
                  ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="9" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد عطلات مسجّلة.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/holidays/index.blade.php ENDPATH**/ ?>