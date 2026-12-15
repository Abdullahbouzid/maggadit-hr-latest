<?php $__env->startSection('title', __('جدول دوام')); ?>
<?php $__env->startSection('crumb', __('جداول الدوام / عرض')); ?>
<?php $__env->startSection('page', 'schedules'); ?>

<?php $__env->startPush('head'); ?>
<style>
  .day-grid th { font-size: 11px; white-space: nowrap; }
  .day-grid td { padding: 8px; vertical-align: middle; }
  .day-name { font-weight: 700; font-size: 12.5px; white-space: nowrap; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e($schedule->name); ?></h1>
      <p class="page-desc mono"><?php echo e($schedule->code ?: '—'); ?> · <?php echo e($schedule->name_en ?: __('بدون اسم إنجليزي')); ?> · <?php echo e($schedule->type->getLabel()); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.schedules.assign', ['schedule' => $schedule->id])); ?>"><?php echo e(__('إسناد موظفين')); ?></a>
      <a class="btn btn-primary" href="<?php echo e(route('admin.schedules.edit', $schedule)); ?>"><?php echo e(__('تعديل الجدول')); ?></a>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.schedules.index')); ?>"><?php echo e(__('رجوع')); ?></a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الأيام والأوقات')); ?></div><div class="stat-value" style="font-size:15px;margin-top:6px"><?php echo e($schedule->weeklySummary()); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('ساعات العمل اليومية')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e(rtrim(rtrim(number_format((float) $schedule->daily_hours, 1), '0'), '.')); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الموظفون المسندون')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e($employees->count()); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الحالة')); ?></div><div class="stat-value" style="font-size:15px;margin-top:6px"><?php echo e($schedule->is_active ? __('نشط') : __('موقوف')); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($schedule->is_default): ?> · افتراضي <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div></div></div></div>
  </div>

  <div class="card mb-16">
    <div class="card-head"><div class="card-title"><?php echo e(__('قواعد الأيام')); ?></div>
      <div class="right"><span class="badge b-neutral no-dot"><?php echo e($schedule->days->where('is_working_day', true)->count()); ?> <?php echo e(__('أيام عمل')); ?></span></div>
    </div>
    <div class="table-wrap">
      <table class="tbl day-grid">
        <thead><tr><th><?php echo e(__('اليوم')); ?></th><th><?php echo e(__('دوام')); ?></th><th><?php echo e(__('من')); ?></th><th><?php echo e(__('إلى')); ?></th><th><?php echo e(__('سماح')); ?></th><th><?php echo e(__('استراحة')); ?></th><th><?php echo e(__('بصمة حضور')); ?></th><th><?php echo e(__('بصمة انصراف')); ?></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = [__('الأحد'), __('الإثنين'), __('الثلاثاء'), __('الأربعاء'), __('الخميس'), __('الجمعة'), __('السبت')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $weekday => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php ($day = $schedule->days->firstWhere('weekday', $weekday)); ?>
            <tr>
              <td class="day-name"><?php echo e($label); ?></td>
              <td>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($day?->is_working_day): ?>
                  <span class="badge b-success"><?php echo e(__('دوام')); ?></span>
                <?php else: ?>
                  <span class="badge b-neutral"><?php echo e(__('راحة')); ?></span>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </td>
              <td class="num mono"><?php echo e($day?->start_time ? substr((string) $day->start_time, 0, 5) : '—'); ?></td>
              <td class="num mono"><?php echo e($day?->end_time ? substr((string) $day->end_time, 0, 5) : '—'); ?></td>
              <td class="num"><?php echo e($day?->grace_minutes !== null ? $day->grace_minutes.__(' د') : '—'); ?></td>
              <td class="num"><?php echo e($day?->break_minutes !== null ? $day->break_minutes.__(' د') : '—'); ?></td>
              <td class="small mono"><?php echo e($day?->punch_in_from ? substr((string) $day->punch_in_from, 0, 5).' → '.substr((string) $day->punch_in_to, 0, 5) : __('افتراضي')); ?></td>
              <td class="small mono"><?php echo e($day?->punch_out_from ? substr((string) $day->punch_out_from, 0, 5).' → '.substr((string) $day->punch_out_to, 0, 5) : __('افتراضي')); ?></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="split-even mb-16">
    <div class="card">
      <div class="card-head"><div class="card-title"><?php echo e(__('أنواع الدوام داخل الجدول')); ?></div>
        <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.shifts.create', ['schedule' => $schedule->id])); ?>"><?php echo e(__('نوع جديد')); ?></a>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th><?php echo e(__('النوع')); ?></th><th><?php echo e(__('من')); ?></th><th><?php echo e(__('إلى')); ?></th><th><?php echo e(__('ليلي')); ?></th><th><?php echo e(__('الحالة')); ?></th><th></th></tr></thead>
          <tbody>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $schedule->shifts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $shift): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td><b><?php echo e($shift->name); ?></b></td>
                <td class="num mono"><?php echo e(substr((string) $shift->start_time, 0, 5)); ?></td>
                <td class="num mono"><?php echo e(substr((string) $shift->end_time, 0, 5)); ?></td>
                <td class="small"><?php echo e($shift->crosses_midnight ? __('نعم') : __('لا')); ?></td>
                <td><span class="badge <?php echo e($shift->is_active ? 'b-success' : 'b-neutral'); ?>"><?php echo e($shift->is_active ? __('نشط') : __('موقوف')); ?></span></td>
                <td><a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.shifts.edit', $shift)); ?>"><?php echo e(__('تعديل')); ?></a></td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr><td colspan="6" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا توجد أنواع دوام لهذا الجدول.')); ?></td></tr>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title"><?php echo e(__('آخر الإسنادات')); ?></div>
        <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.schedules.assign', ['schedule' => $schedule->id])); ?>"><?php echo e(__('إسناد')); ?></a>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('من تاريخ')); ?></th><th><?php echo e(__('إلى تاريخ')); ?></th><th><?php echo e(__('بواسطة')); ?></th></tr></thead>
          <tbody>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $assignments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $assignment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td class="small"><?php echo e($assignment->employee?->full_name_ar); ?></td>
                <td class="num small"><?php echo e($assignment->effective_from?->format('Y-m-d')); ?></td>
                <td class="num small"><?php echo e($assignment->effective_to?->format('Y-m-d') ?? __('مفتوح')); ?></td>
                <td class="small"><?php echo e($assignment->assignedBy?->name ?? '—'); ?></td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr><td colspan="4" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا توجد إسنادات مؤرخة.')); ?></td></tr>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title"><?php echo e(__('الموظفون على هذا الجدول')); ?></div>
      <div class="right"><span class="badge b-neutral no-dot"><?php echo e($employees->count()); ?> <?php echo e(__('موظف')); ?></span></div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('القسم')); ?></th><th><?php echo e(__('الموقع')); ?></th><th><?php echo e(__('الحالة')); ?></th><th></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td><div class="person"><span class="avatar"><?php echo e(mb_substr($employee->full_name_ar, 0, 1)); ?></span><div><div class="p-name"><?php echo e($employee->full_name_ar); ?></div><div class="p-meta mono"><?php echo e($employee->employee_number); ?></div></div></div></td>
              <td class="small"><?php echo e($employee->department?->name_ar ?? '—'); ?></td>
              <td class="small"><?php echo e($employee->workLocation?->name_ar ?? '—'); ?></td>
              <td class="small"><?php echo e($employee->status->getLabel()); ?></td>
              <td><a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.employees.show', $employee)); ?>"><?php echo e(__('عرض')); ?></a></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا يوجد موظفون مسندون لهذا الجدول.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/schedules/show.blade.php ENDPATH**/ ?>