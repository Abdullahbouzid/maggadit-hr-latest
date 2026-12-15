<?php $__env->startSection('title', __('سجل حضور')); ?>
<?php $__env->startSection('crumb', __('سجلات الحضور / عرض')); ?>
<?php $__env->startSection('page', 'attendance'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e($record->employee?->full_name_ar); ?></h1>
      <p class="page-desc mono"><?php echo e($record->employee?->employee_number); ?> · <?php echo e($record->work_date?->format('Y-m-d')); ?> · <?php echo e($record->status->getLabel()); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.employees.show', $record->employee)); ?>"><?php echo e(__('ملف الموظف')); ?></a>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if((int) ($record->raw_late_minutes ?? $record->late_minutes) > 0): ?>
        <a class="btn btn-primary" href="<?php echo e(route('admin.attendance.justify.form', $record)); ?>"><?php echo e(__('تبرير التأخير')); ?></a>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('attendance.delete')): ?>
        <?php echo $__env->make('admin.partials.delete-form', [
          'action' => route('admin.attendance.destroy', $record),
          'confirm' => __('حذف سجل الحضور').' — '.$record->work_date?->format('Y-m-d').'؟',
          'buttonClass' => 'btn btn-outline is-danger',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.attendance.index')); ?>"><?php echo e(__('رجوع')); ?></a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الحضور')); ?></div><div class="stat-value mono" style="font-size:20px"><?php echo e($record->check_in_at?->format('H:i') ?? '—'); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الانصراف')); ?></div><div class="stat-value mono" style="font-size:20px"><?php echo e($record->check_out_at?->format('H:i') ?? '—'); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('ساعات العمل')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e(number_format($record->worked_minutes / 60, 2)); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الحالة')); ?></div><div class="stat-value" style="font-size:15px;margin-top:6px"><?php echo e($record->status->getLabel()); ?></div></div></div></div>
  </div>

  <div class="split-even">
    <div class="card">
      <div class="card-head"><div class="card-title"><?php echo e(__('تفاصيل التسجيل')); ?></div></div>
      <div class="card-body">
        <div class="form-grid two">
          <div><div class="stat-label"><?php echo e(__('الموقع')); ?></div><div><?php echo e($record->workLocation?->name_ar ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('نوع التسجيل')); ?></div><div><?php echo e($record->is_manual ? __('يدوي (إدارة)') : __('آلي (GPS)')); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('تأخير مسجّل')); ?></div><div class="mono"><?php echo e((int) ($record->raw_late_minutes ?? $record->late_minutes)); ?> <?php echo e(__('دقيقة')); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('تأخير مبرَّر')); ?></div><div class="mono"><?php echo e((int) $record->justified_minutes); ?> <?php echo e(__('دقيقة')); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('تأخير محتسب')); ?></div><div class="mono"><?php echo e((int) $record->late_minutes); ?> <?php echo e(__('دقيقة')); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('انصراف مبكر')); ?></div><div class="mono"><?php echo e((int) $record->early_leave_minutes); ?> <?php echo e(__('دقيقة')); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('عمل إضافي')); ?></div><div class="mono"><?php echo e((int) $record->overtime_minutes); ?> <?php echo e(__('دقيقة')); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('الجدول المجدول')); ?></div><div class="mono"><?php echo e($record->scheduled_start_at?->format('H:i') ?? '—'); ?> — <?php echo e($record->scheduled_end_at?->format('H:i') ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('مسافة الحضور')); ?></div><div class="mono"><?php echo e($record->check_in_distance_m !== null ? $record->check_in_distance_m.__(' م') : '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('مسافة الانصراف')); ?></div><div class="mono"><?php echo e($record->check_out_distance_m !== null ? $record->check_out_distance_m.__(' م') : '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('دقة GPS')); ?></div><div class="mono"><?php echo e($record->check_in_accuracy_m !== null ? $record->check_in_accuracy_m.__(' م') : '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('الجهاز')); ?></div><div class="mono small"><?php echo e($record->check_in_device ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('ملاحظات الإدارة')); ?></div><div><?php echo e($record->notes ?? '—'); ?></div></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title"><?php echo e(__('تعديلات وتبريرات')); ?></div></div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th><?php echo e(__('قبل')); ?></th><th><?php echo e(__('بعد')); ?></th><th><?php echo e(__('السبب')); ?></th><th><?php echo e(__('بواسطة')); ?></th><th><?php echo e(__('التاريخ')); ?></th></tr></thead>
          <tbody>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $adjustments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $adjustment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td class="small mono"><?php echo e($adjustment->before ? json_encode($adjustment->before, JSON_UNESCAPED_UNICODE) : '—'); ?></td>
                <td class="small mono"><?php echo e($adjustment->after ? json_encode($adjustment->after, JSON_UNESCAPED_UNICODE) : '—'); ?></td>
                <td class="small"><?php echo e($adjustment->reason ?? '—'); ?></td>
                <td class="small"><?php echo e($adjustment->adjustedBy?->name ?? '—'); ?></td>
                <td class="num small"><?php echo e($adjustment->created_at?->format('Y-m-d H:i')); ?></td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr><td colspan="5" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا توجد تعديلات.')); ?></td></tr>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card mt-16">
    <div class="card-head"><div class="card-title"><?php echo e(__('أحداث البصمة')); ?></div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('الحدث')); ?></th><th><?php echo e(__('النتيجة')); ?></th><th><?php echo e(__('السبب')); ?></th><th><?php echo e(__('المسافة')); ?></th><th><?php echo e(__('الوقت')); ?></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td class="small"><?php echo e($event->type); ?></td>
              <td class="small"><?php echo e($event->result); ?></td>
              <td class="small"><?php echo e($event->rejection_reason ?? '—'); ?></td>
              <td class="num small"><?php echo e($event->distance_m !== null ? $event->distance_m.__(' م') : '—'); ?></td>
              <td class="num small"><?php echo e($event->created_at?->format('Y-m-d H:i:s')); ?></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا توجد أحداث.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/attendance/show.blade.php ENDPATH**/ ?>