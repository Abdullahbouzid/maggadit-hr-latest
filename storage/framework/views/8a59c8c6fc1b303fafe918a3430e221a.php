<?php $__env->startSection('title', __('سجل التدقيق')); ?>
<?php $__env->startSection('crumb', __('سجل التدقيق')); ?>
<?php $__env->startSection('page', 'audit'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('سجل التدقيق')); ?></h1>
      <p class="page-desc"><?php echo e($logs->total()); ?> <?php echo e(__('عملية مسجّلة · كل إجراء حساس يُحفظ مع المستخدم والوقت وعنوان IP')); ?></p>
    </div>
  </div>

  <form class="card card-body mb-16" method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div class="field" style="flex:1;min-width:220px">
      <label><?php echo e(__('بحث في الوصف')); ?></label>
      <input class="input" type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="<?php echo e(__('اسم الموظف أو وصف العملية…')); ?>">
    </div>
    <div class="field" style="min-width:200px">
      <label><?php echo e(__('نوع العملية')); ?></label>
      <select class="input" name="action">
        <option value=""><?php echo e(__('الكل')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $actions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($action); ?>" <?php if(request('action') === $action): echo 'selected'; endif; ?>><?php echo e($action); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field" style="min-width:170px">
      <label><?php echo e(__('التاريخ')); ?></label>
      <input class="input" type="date" name="date" value="<?php echo e(request('date')); ?>">
    </div>
    <button class="btn btn-primary" type="submit"><?php echo e(__('تصفية')); ?></button>
  </form>

  <div class="card">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th><?php echo e(__('العملية')); ?></th><th><?php echo e(__('الوصف')); ?></th><th><?php echo e(__('المستخدم')); ?></th><th>IP</th><th><?php echo e(__('الوقت')); ?></th></tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td><span class="badge b-info no-dot mono"><?php echo e($log->action); ?></span></td>
              <td><?php echo e($log->description); ?></td>
              <td class="small"><?php echo e($log->user?->name ?? __('النظام')); ?></td>
              <td class="num small"><?php echo e($log->ip ?? '—'); ?></td>
              <td class="num small"><?php echo e($log->created_at?->format('Y-m-d H:i')); ?></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="5" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد عمليات مسجّلة بعد.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php echo $__env->make('admin.partials.pagination', ['paginator' => $logs], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/audit/index.blade.php ENDPATH**/ ?>