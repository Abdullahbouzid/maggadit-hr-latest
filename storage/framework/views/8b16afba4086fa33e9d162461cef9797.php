<?php $__env->startSection('title', __('رفض طلب إجازة')); ?>
<?php $__env->startSection('crumb', __('طلبات الإجازات / رفض')); ?>
<?php $__env->startSection('page', 'leave-requests'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('رفض طلب إجازة')); ?></h1>
      <p class="page-desc"><?php echo e($leave->employee?->full_name_ar); ?> · <?php echo e($leave->leaveType?->name_ar); ?> · <?php echo e($leave->start_date?->format('Y-m-d')); ?> — <?php echo e($leave->end_date?->format('Y-m-d')); ?></p>
    </div>
    <div class="page-actions"><a class="btn btn-ghost" href="<?php echo e(route('admin.leave-requests.show', $leave)); ?>"><?php echo e(__('رجوع للطلب')); ?></a></div>
  </div>
  <div class="card" style="max-width:800px"><div class="card-body">
    <form method="POST" action="<?php echo e(route('admin.leave-requests.reject', $leave)); ?>">
      <?php echo csrf_field(); ?>
      <div class="field">
        <label><?php echo e(__('سبب الرفض')); ?></label>
        <textarea class="input" name="notes" rows="4" required><?php echo e(old('notes')); ?></textarea>
      </div>
      <div class="row mt-16">
        <button class="btn btn-outline" type="submit"><?php echo e(__('تأكيد الرفض')); ?></button>
        <a class="btn btn-ghost" href="<?php echo e(route('admin.leave-requests.show', $leave)); ?>"><?php echo e(__('إلغاء')); ?></a>
      </div>
    </form>
  </div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/leave-requests/reject.blade.php ENDPATH**/ ?>