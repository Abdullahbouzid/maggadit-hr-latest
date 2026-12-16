<?php $__env->startSection('title', __('جدول دوام جديد')); ?>
<?php $__env->startSection('crumb', __('جداول الدوام / إضافة')); ?>
<?php $__env->startSection('page', 'schedules'); ?>

<?php $__env->startPush('head'); ?>
<style>
  .day-grid th { font-size: 11px; white-space: nowrap; }
  .day-grid td { padding: 6px 8px; vertical-align: middle; }
  .day-grid .input { padding: 6px 8px; font-size: 12px; min-width: 92px; }
  .day-grid tr.is-off td { background: #fafafd; }
  .day-grid tr.is-off .input { opacity: .5; }
  .day-name { font-weight: 700; font-size: 12.5px; white-space: nowrap; }
  .window-legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 11.5px; color: var(--ink-400); margin-top: 8px; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div><h1 class="page-title"><?php echo e(__('جدول دوام جديد')); ?></h1><p class="page-desc"><?php echo e(__('حدّد الأوقات الافتراضية ثم خصّص كل يوم على حدة — يمكن جعل بعض الأيام صباحية وأخرى مسائية.')); ?></p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="<?php echo e(route('admin.schedules.index')); ?>"><?php echo e(__('رجوع للجداول')); ?></a></div>
  </div>
  <div class="card"><div class="card-body">
    <?php echo $__env->make('admin.schedules._form', ['schedule' => null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/schedules/create.blade.php ENDPATH**/ ?>