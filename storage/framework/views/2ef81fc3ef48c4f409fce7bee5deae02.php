<?php $__env->startSection('title', $announcement->title); ?>
<?php $__env->startSection('crumb', __('الإعلانات / عرض')); ?>
<?php $__env->startSection('page', 'announcements'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e($announcement->title); ?></h1>
      <p class="page-desc">
        <?php echo e($announcement->start_date->format('Y-m-d')); ?> → <?php echo e($announcement->end_date->format('Y-m-d')); ?>

        · <?php echo e($announcement->daysCount()); ?> <?php echo e(__('يوم')); ?>

        · <?php echo e($announcement->targetLabel()); ?>

      </p>
    </div>
    <div class="page-actions">
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('announcements.update')): ?>
        <a class="btn btn-outline" href="<?php echo e(route('admin.announcements.edit', $announcement)); ?>"><?php echo e(__('تعديل')); ?></a>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($announcement->applied_at): ?>
          <form class="inline-form" method="POST" action="<?php echo e(route('admin.announcements.revert', $announcement)); ?>" data-confirm="<?php echo e(__('إلغاء التطبيق وحذف سجلات الحضور المولّدة؟ لا تُعكس حركات الأرصدة.')); ?>">
            <?php echo csrf_field(); ?>
            <button class="btn btn-outline is-danger" type="submit"><?php echo e(__('إلغاء التطبيق')); ?></button>
          </form>
        <?php else: ?>
          <form class="inline-form" method="POST" action="<?php echo e(route('admin.announcements.apply', $announcement)); ?>" data-confirm="<?php echo e(__('تطبيق الإعلان الآن على سجل الحضور؟')); ?>">
            <?php echo csrf_field(); ?>
            <button class="btn btn-primary" type="submit"><?php echo e(__('تطبيق على الحضور')); ?></button>
          </form>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.announcements.index')); ?>"><?php echo e(__('رجوع')); ?></a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="card"><div class="card-body">
      <div class="stat-label"><?php echo e(__('الموظفون المستهدفون')); ?></div>
      <div class="stat-value"><?php echo e($targets->count()); ?></div>
    </div></div>
    <div class="card"><div class="card-body">
      <div class="stat-label"><?php echo e(__('سجلات أُنشئت')); ?></div>
      <div class="stat-value"><?php echo e($announcement->records_count); ?></div>
    </div></div>
    <div class="card"><div class="card-body">
      <div class="stat-label"><?php echo e(__('نوع الإجازة')); ?></div>
      <div class="stat-value" style="font-size:18px"><?php echo e($announcement->leaveType?->name_ar ?: __('بدون')); ?></div>
    </div></div>
    <div class="card"><div class="card-body">
      <div class="stat-label"><?php echo e(__('الحالة')); ?></div>
      <div class="stat-value" style="font-size:18px"><?php echo e($announcement->applied_at ? __('مطبَّق') : __('غير مطبَّق')); ?></div>
      <div class="small muted"><?php echo e($announcement->applied_at?->format('Y-m-d H:i')); ?></div>
    </div></div>
  </div>

  <div class="card mb-16">
    <div class="card-head"><div class="card-title"><?php echo e(__('تفاصيل الإعلان')); ?></div></div>
    <div class="card-body">
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($announcement->body): ?>
        <p style="margin-top:0"><?php echo e($announcement->body); ?></p>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <div class="row wrap" style="gap:22px">
        <div><div class="small muted"><?php echo e(__('تسجيل الحضور')); ?></div><b><?php echo e($announcement->marks_attendance ? __('نعم') : __('لا')); ?></b></div>
        <div><div class="small muted"><?php echo e(__('كعطلة رسمية')); ?></div><b><?php echo e($announcement->as_holiday ? __('نعم') : __('لا')); ?></b></div>
        <div><div class="small muted"><?php echo e(__('خصم من الرصيد')); ?></div><b><?php echo e($announcement->deducts_balance ? __('نعم') : __('لا')); ?></b></div>
        <div><div class="small muted"><?php echo e(__('إشعار الموظفين')); ?></div><b><?php echo e($announcement->notify_employees ? __('نعم') : __('لا')); ?></b></div>
        <div><div class="small muted"><?php echo e(__('أنشأه')); ?></div><b><?php echo e($announcement->creator?->name ?: '—'); ?></b></div>
      </div>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($announcement->departments->isNotEmpty()): ?>
        <div class="mt-16">
          <div class="small muted"><?php echo e(__('الأقسام المستهدفة')); ?></div>
          <div class="row wrap" style="gap:6px">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $announcement->departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $department): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <span class="badge b-neutral"><?php echo e($department->name_ar); ?></span>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </div>
        </div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($announcement->employees->isNotEmpty()): ?>
        <div class="mt-16">
          <div class="small muted"><?php echo e(__('الموظفون المستهدفون')); ?></div>
          <div class="row wrap" style="gap:6px">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $announcement->employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <span class="badge b-neutral"><?php echo e($employee->employee_number); ?> — <?php echo e($employee->full_name_ar); ?></span>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </div>
        </div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($announcement->notes): ?>
        <div class="mt-16"><div class="small muted"><?php echo e(__('ملاحظات')); ?></div><div><?php echo e($announcement->notes); ?></div></div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div class="card-title"><?php echo e(__('سجلات الحضور المولّدة')); ?></div>
      <div class="small muted"><?php echo e(__('أحدث 50 سجلاً')); ?></div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('التاريخ')); ?></th><th><?php echo e(__('الحالة')); ?></th><th><?php echo e(__('ملاحظة')); ?></th></tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td><b><?php echo e($record->employee?->full_name_ar); ?></b><div class="sub"><?php echo e($record->employee?->employee_number); ?></div></td>
              <td class="num"><?php echo e($record->work_date?->format('Y-m-d')); ?></td>
              <td><span class="badge b-info"><?php echo e($record->status?->getLabel()); ?></span></td>
              <td class="small"><?php echo e($record->notes); ?></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="4" class="muted" style="text-align:center;padding:26px"><?php echo e(__('لم تُسجَّل أي سجلات بعد.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/announcements/show.blade.php ENDPATH**/ ?>