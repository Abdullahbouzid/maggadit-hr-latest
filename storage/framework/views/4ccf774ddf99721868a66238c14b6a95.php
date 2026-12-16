<?php $__env->startSection('title', __('جداول وأنواع الدوام')); ?>
<?php $__env->startSection('crumb', __('جداول وأنواع الدوام')); ?>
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
    <div>
      <h1 class="page-title"><?php echo e(__('جداول وأنواع الدوام')); ?></h1>
      <p class="page-desc"><?php echo e(__('اضبط أيام العمل وأوقات البصمة لكل جدول، وأسند الموظفين — مع دعم الورديات الصباحية والمسائية والجداول المتغيّرة يومياً.')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.schedules.assign')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-fingerprint"></use></svg> <?php echo e(__('إسناد الموظفين')); ?>

      </a>
      <a class="btn btn-primary" href="<?php echo e(route('admin.schedules.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('جدول دوام جديد')); ?>

      </a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-clock"></use></svg></div>
        <div><div class="stat-label"><?php echo e(__('جداول الدوام')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e($schedules->count()); ?></div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon green"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-users"></use></svg></div>
        <div><div class="stat-label"><?php echo e(__('موظفون مسندون')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e($totalEmployees - $unassignedEmployees); ?> <small>/ <?php echo e($totalEmployees); ?></small></div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon amber"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-briefcase"></use></svg></div>
        <div><div class="stat-label"><?php echo e(__('أنواع الدوام')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e($shifts->count()); ?></div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon blue"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-badge-check"></use></svg></div>
        <div><div class="stat-label"><?php echo e(__('الجدول الافتراضي')); ?></div><div class="stat-value" style="font-size:15px;margin-top:6px"><?php echo e($schedules->firstWhere('is_default', true)?->name ?? '—'); ?></div></div>
      </div>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div class="card-title"><?php echo e(__('جداول الدوام')); ?></div>
      <div class="right"><span class="badge b-neutral no-dot"><?php echo e($schedules->count()); ?> <?php echo e(__('جدول')); ?></span></div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th><?php echo e(__('الجدول')); ?></th><th><?php echo e(__('النوع')); ?></th><th><?php echo e(__('الأيام والأوقات')); ?></th><th><?php echo e(__('ساعات/يوم')); ?></th><th><?php echo e(__('السماح')); ?></th><th><?php echo e(__('وقت البصمة')); ?></th><th><?php echo e(__('الموظفون')); ?></th><th><?php echo e(__('الحالة')); ?></th><th></th></tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $schedules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $schedule): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <b><a href="<?php echo e(route('admin.schedules.show', $schedule)); ?>"><?php echo e($schedule->name); ?></a></b>
                <div class="sub mono"><?php echo e($schedule->code ?: '—'); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($schedule->name_en): ?> · <?php echo e($schedule->name_en); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
              </td>
              <td>
                <span class="badge <?php echo e(['fixed' => 'b-info', 'shift' => 'b-warning', 'flexible' => 'b-success'][$schedule->type->value] ?? 'b-neutral'); ?>">
                  <?php echo e($schedule->type->getLabel()); ?>

                </span>
              </td>
              <td class="small"><?php echo e($schedule->weeklySummary()); ?></td>
              <td class="num"><?php echo e(rtrim(rtrim(number_format((float) $schedule->daily_hours, 1), '0'), '.')); ?></td>
              <td class="num"><?php echo e($schedule->grace_minutes); ?> <?php echo e(__('د')); ?></td>
              <td class="small mono">
                <?php echo e($schedule->punch_in_from ? substr((string) $schedule->punch_in_from, 0, 5) : '—'); ?>

                <span class="muted">→</span>
                <?php echo e($schedule->punch_in_to ? substr((string) $schedule->punch_in_to, 0, 5) : '—'); ?>

              </td>
              <td class="num"><?php echo e($schedule->employees_count); ?></td>
              <td>
                <span class="badge <?php echo e($schedule->is_active ? 'b-success' : 'b-neutral'); ?>"><?php echo e($schedule->is_active ? __('نشط') : __('موقوف')); ?></span>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($schedule->is_default): ?><span class="badge b-info"><?php echo e(__('افتراضي')); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </td>
              <td class="row" style="gap:4px">
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.schedules.show', $schedule)); ?>"><?php echo e(__('عرض')); ?></a>
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.schedules.edit', $schedule)); ?>"><?php echo e(__('تعديل')); ?></a>
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.schedules.assign', ['schedule' => $schedule->id])); ?>"><?php echo e(__('إسناد')); ?></a>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="9" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد جداول دوام بعد. أضف أول جدول دوام.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div>
        <div class="card-title"><?php echo e(__('أنواع الدوام / الورديات')); ?></div>
        <div class="card-sub"><?php echo e(__('أنواع جاهزة تُستخدم للإسناد السريع ولعرض الورديات الصباحية والمسائية')); ?></div>
      </div>
      <div class="right">
        <span class="badge b-neutral no-dot"><?php echo e($shifts->count()); ?> <?php echo e(__('نوع')); ?></span>
        <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.shifts.create')); ?>"><?php echo e(__('نوع جديد')); ?></a>
      </div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('النوع')); ?></th><th><?php echo e(__('الجدول التابع')); ?></th><th><?php echo e(__('من')); ?></th><th><?php echo e(__('إلى')); ?></th><th><?php echo e(__('ليلية')); ?></th><th><?php echo e(__('موظفون')); ?></th><th><?php echo e(__('الحالة')); ?></th><th></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $shifts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $shift): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td><b><?php echo e($shift->name); ?></b></td>
              <td class="small muted"><?php echo e($shift->schedule?->name ?? '—'); ?></td>
              <td class="num mono"><?php echo e(substr((string) $shift->start_time, 0, 5)); ?></td>
              <td class="num mono"><?php echo e(substr((string) $shift->end_time, 0, 5)); ?></td>
              <td class="small"><?php echo e($shift->crosses_midnight ? __('نعم') : __('لا')); ?></td>
              <td class="num"><?php echo e($shift->assignments_count); ?></td>
              <td><span class="badge <?php echo e($shift->is_active ? 'b-success' : 'b-neutral'); ?>"><?php echo e($shift->is_active ? __('نشط') : __('موقوف')); ?></span></td>
              <td>
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.shifts.edit', $shift)); ?>"><?php echo e(__('تعديل')); ?></a>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="8" class="muted" style="text-align:center;padding:26px"><?php echo e(__('لا توجد أنواع دوام مسجّلة.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/schedules/index.blade.php ENDPATH**/ ?>