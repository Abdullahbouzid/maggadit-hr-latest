<?php $__env->startSection('title', __('أرصدة الإجازات')); ?>
<?php $__env->startSection('crumb', __('أرصدة الإجازات')); ?>
<?php $__env->startSection('page', 'leave-balances'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('أرصدة الإجازات')); ?></h1>
      <p class="page-desc"><?php echo e(__('كل عملية شحن أو خصم تُسجَّل في سجل حركات الأرصدة مع الرصيد قبل وبعد.')); ?></p>
      <div class="page-actions">
      <a class="btn btn-primary" href="<?php echo e(route('admin.leave-balances.charge.form')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('شحن / خصم رصيد')); ?>

      </a>
    </div>
  </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div class="card-title"><?php echo e(__('الأرصدة الحالية')); ?></div>
      <form method="GET" class="row" style="gap:8px">
        <select class="select" name="type" style="width:180px">
          <option value=""><?php echo e(__('كل الأنواع')); ?></option>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($type->id); ?>" <?php if(request('type') == $type->id): echo 'selected'; endif; ?>><?php echo e($type->name_ar); ?></option>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </select>
        <button class="btn btn-outline btn-sm" type="submit"><?php echo e(__('تصفية')); ?></button>
      </form>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('نوع الإجازة')); ?></th><th><?php echo e(__('السنة')); ?></th><th><?php echo e(__('الرصيد (يوم)')); ?></th><th><?php echo e(__('الرصيد (ساعة)')); ?></th><th><?php echo e(__('المستخدم (يوم)')); ?></th><th><?php echo e(__('المرحّل (ساعة)')); ?></th></tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $balances; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $balance): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar"><?php echo e(mb_substr($balance->employee?->full_name_ar ?? __('م'), 0, 1)); ?></span>
                  <div>
                    <div class="p-name"><a href="<?php echo e(route('admin.leave-balances.show', $balance->employee_id)); ?>"><?php echo e($balance->employee?->full_name_ar); ?></a></div>
                    <div class="p-meta mono"><?php echo e($balance->employee?->employee_number); ?></div>
                  </div>
                </div>
              </td>
              <td class="small"><?php echo e($balance->leaveType?->name_ar); ?></td>
              <td class="num"><?php echo e($balance->year); ?></td>
              <td class="num"><b><?php echo e(number_format($balance->balance_minutes / 60 / max(1, (float) $balance->employee?->daily_hours), 2)); ?></b></td>
              <td class="num"><?php echo e(number_format($balance->balance_minutes / 60, 1)); ?></td>
              <td class="num"><?php echo e(number_format($balance->used_minutes / 60 / max(1, (float) $balance->employee?->daily_hours), 2)); ?></td>
              <td class="num"><?php echo e(number_format($balance->carried_minutes / 60, 1)); ?></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="7" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد أرصدة.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php echo $__env->make('admin.partials.pagination', ['paginator' => $balances], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title"><?php echo e(__('سجل حركات الأرصدة')); ?></div>
        <div class="card-sub"><?php echo e(__('آخر 10 عمليات')); ?></div>
      </div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('النوع')); ?></th><th><?php echo e(__('العملية')); ?></th><th><?php echo e(__('الكمية')); ?></th><th><?php echo e(__('قبل (س)')); ?></th><th><?php echo e(__('بعد (س)')); ?></th><th><?php echo e(__('السبب')); ?></th><th><?php echo e(__('المنفّذ')); ?></th><th><?php echo e(__('التاريخ')); ?></th></tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tx): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td class="small"><a href="<?php echo e(route('admin.leave-balances.show', $tx->employee_id)); ?>"><?php echo e($tx->employee?->full_name_ar); ?></a></td>
              <td class="small"><?php echo e($tx->leaveType?->name_ar); ?></td>
              <td><span class="badge <?php echo e($tx->type->value === 'add' ? 'b-success' : ($tx->type->value === 'deduct' ? 'b-danger' : 'b-info')); ?>"><?php echo e(['add' => __('إضافة'), 'deduct' => __('خصم'), 'correction' => __('تصحيح')][$tx->type->value]); ?></span></td>
              <td class="num"><?php echo e(rtrim(rtrim(number_format((float) $tx->quantity, 2), '0'), '.')); ?> <?php echo e(['days' => __('يوم'), 'hours' => __('ساعة'), 'half_day' => __('نصف يوم')][$tx->unit->value] ?? ''); ?></td>
              <td class="num"><?php echo e(number_format($tx->balance_before_minutes / 60, 1)); ?></td>
              <td class="num"><?php echo e(number_format($tx->balance_after_minutes / 60, 1)); ?></td>
              <td class="small"><?php echo e($tx->reason); ?></td>
              <td class="small"><?php echo e($tx->createdBy?->name ?? __('النظام')); ?></td>
              <td class="num small"><?php echo e($tx->created_at?->format('Y-m-d H:i')); ?></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="9" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد حركات بعد.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/leave-balances/index.blade.php ENDPATH**/ ?>