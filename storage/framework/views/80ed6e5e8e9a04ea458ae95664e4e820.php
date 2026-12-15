<?php $__env->startSection('title', __('مراجعة المحاولات')); ?>
<?php $__env->startSection('crumb', __('مراجعة المحاولات')); ?>
<?php $__env->startSection('page', 'attendance-review'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('مراجعة محاولات التسجيل المرفوضة')); ?></h1>
      <p class="page-desc"><?php echo e(__('محاولات خارج النطاق الجغرافي أو بموقع وهمي — تُسجَّل تلقائياً على الخادم.')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.attendance.index')); ?>"><?php echo e(__('سجلات الحضور')); ?></a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:14px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="width:240px">
          <label><?php echo e(__('سبب الرفض')); ?></label>
          <select class="select" name="reason">
            <option value=""><?php echo e(__('كل الأسباب')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $reasons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reason): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($reason); ?>" <?php if(request('reason') === $reason): echo 'selected'; endif; ?>><?php echo e($reason); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <button class="btn btn-primary" type="submit"><?php echo e(__('تصفية')); ?></button>
        <a class="btn btn-ghost" href="<?php echo e(route('admin.attendance.review')); ?>"><?php echo e(__('مسح')); ?></a>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('موقع العمل')); ?></th><th><?php echo e(__('العملية')); ?></th><th><?php echo e(__('السبب')); ?></th><th><?php echo e(__('المسافة')); ?></th><th><?php echo e(__('الإحداثيات المرسلة')); ?></th><th><?php echo e(__('الجهاز')); ?></th><th><?php echo e(__('الوقت')); ?></th><th></th></tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar red"><?php echo e(mb_substr($event->employee?->full_name_ar ?? __('م'), 0, 1)); ?></span>
                  <div>
                    <div class="p-name"><?php echo e($event->employee?->full_name_ar); ?></div>
                    <div class="p-meta mono"><?php echo e($event->employee?->employee_number); ?></div>
                  </div>
                </div>
              </td>
              <td class="small"><?php echo e($event->workLocation?->name_ar ?? $event->employee?->workLocation?->name_ar ?? '—'); ?></td>
              <td class="small"><?php echo e($event->type === 'check_in' ? __('حضور') : __('انصراف')); ?></td>
              <td><span class="badge b-danger"><?php echo e($event->rejection_reason); ?></span></td>
              <td class="num"><?php echo e($event->distance_m !== null ? $event->distance_m.__(' م') : '—'); ?></td>
              <td class="small mono">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($event->latitude && $event->longitude): ?>
                  <?php echo e(number_format((float) $event->latitude, 5)); ?>, <?php echo e(number_format((float) $event->longitude, 5)); ?>

                <?php else: ?>
                  —
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </td>
              <td class="small"><?php echo e($event->device ?? '—'); ?></td>
              <td class="num small"><?php echo e($event->event_at?->format('Y-m-d H:i')); ?></td>
              <td>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('attendance.delete')): ?>
                  <?php echo $__env->make('admin.partials.delete-form', [
                    'action' => route('admin.attendance.review.destroy', $event),
                    'confirm' => __('حذف المحاولة المرفوضة') . ' — ' . ($event->event_at?->format('Y-m-d H:i') ?? '') . '؟',
                  ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="9" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد محاولات مرفوضة.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php echo $__env->make('admin.partials.pagination', ['paginator' => $events], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/attendance/review.blade.php ENDPATH**/ ?>