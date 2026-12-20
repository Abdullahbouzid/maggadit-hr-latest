<?php $__env->startSection('title', __('أنواع الإجازات')); ?>
<?php $__env->startSection('crumb', __('أنواع الإجازات')); ?>
<?php $__env->startSection('page', 'leave-types'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('أنواع الإجازات')); ?></h1>
      <p class="page-desc"><?php echo e($types->count()); ?> <?php echo e(__('أنواع · إعدادات مستقلة لكل نوع (الرصيد، الترحيل، العطلات، الموافقات)')); ?></p>
      <div class="page-actions">
      <a class="btn btn-primary" href="<?php echo e(route('admin.leave-types.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('نوع جديد')); ?>

      </a>
    </div>
  </div>
  </div>

  <div class="card mb-16">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th><?php echo e(__('النوع')); ?></th>
            <th><?php echo e(__('الرمز')); ?></th>
            <th><?php echo e(__('الرصيد السنوي')); ?></th>
            <th><?php echo e(__('ترحيل')); ?></th>
            <th><?php echo e(__('حد الترحيل')); ?></th>
            <th><?php echo e(__('موافقة')); ?></th>
            <th><?php echo e(__('يخصم رصيد')); ?></th>
            <th><?php echo e(__('العطلات')); ?></th>
            <th><?php echo e(__('أيام الراحة')); ?></th>
            <th><?php echo e(__('مدفوع')); ?></th>
            <th><?php echo e(__('إجراءات')); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td><b><a href="<?php echo e(route('admin.leave-types.show', $type)); ?>"><?php echo e($type->name_ar); ?></a></b><div class="sub"><?php echo e($type->name_en); ?></div></td>
              <td class="mono small"><?php echo e($type->code); ?></td>
              <td class="num"><?php echo e(rtrim(rtrim(number_format((float) $type->annual_days, 2), '0'), '.')); ?> <?php echo e(__('يوم')); ?></td>
              <td class="small"><?php echo e($type->carry_over ? __('نعم') : __('لا')); ?></td>
              <td class="num"><?php echo e(rtrim(rtrim(number_format((float) $type->max_carry_over_days, 2), '0'), '.')); ?></td>
              <td class="small"><?php echo e($type->requires_approval ? __('نعم') : __('لا')); ?></td>
              <td class="small"><?php echo e($type->deducts_balance ? __('نعم') : __('لا')); ?></td>
              <td class="small"><?php echo e($type->counts_holidays ? __('نعم') : __('لا')); ?></td>
              <td class="small"><?php echo e($type->counts_weekends ? __('نعم') : __('لا')); ?></td>
              <td class="small"><?php echo e($type->is_paid ? __('نعم') : __('لا')); ?></td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.leave-types.show', $type)); ?>"><?php echo e(__('عرض')); ?></a>
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.leave-types.edit', $type)); ?>"><?php echo e(__('تعديل')); ?></a>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-types.delete')): ?>
                  <?php echo $__env->make('admin.partials.delete-form', [
                    'action' => route('admin.leave-types.destroy', $type),
                    'confirm' => __('حذف نوع الإجازة').' '.$type->name_ar.'؟',
                  ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="11" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد أنواع إجازات.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/leave-types/index.blade.php ENDPATH**/ ?>