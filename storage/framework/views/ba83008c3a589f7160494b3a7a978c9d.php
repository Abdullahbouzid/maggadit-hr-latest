<?php $__env->startSection('title', __('لوحة التحكم')); ?>
<?php $__env->startSection('crumb', __('لوحة التحكم')); ?>
<?php $__env->startSection('page', 'dashboard'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('صباح الخير،')); ?> <?php echo e(auth()->user()->name); ?></h1>
      <p class="page-desc"><?php echo e(now()->translatedFormat(__('l، j F Y'))); ?> <?php echo e(__('· المقر الرئيسي وجميع الفروع')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.reports.export')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-download"></use></svg> <?php echo e(__('تصدير التقرير')); ?>

      </a>
      <a class="btn btn-primary" href="<?php echo e(route('admin.attendance.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('تسجيل حضور يدوي')); ?>

      </a>
    </div>
  </div>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($rejectedToday > 0): ?>
    <div class="note mb-16">
      <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-shield-check"></use></svg>
      <div><b><?php echo e($rejectedToday); ?> <?php echo e(__('محاولات تسجيل خارج النطاق الجغرافي')); ?></b> <?php echo e(__('اليوم —')); ?>

        <a href="<?php echo e(route('admin.attendance.review')); ?>" style="font-weight:700;text-decoration:underline"><?php echo e(__('فتح المراجعة')); ?></a></div>
    </div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <div class="grid g5 mb-16">
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon green"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-user-check"></use></svg></div>
        <div>
          <div class="stat-label"><?php echo e(__('الحاضرون اليوم')); ?></div>
          <div class="stat-value"><?php echo e($stats['present']); ?> <small>/ <?php echo e($stats['total']); ?></small></div>
          <div class="stat-trend <?php echo e($deltas['present'] >= 0 ? 'up' : 'down'); ?>">
            <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-trending-up"></use></svg>
            <?php echo e($deltas['present'] >= 0 ? '+' : ''); ?><?php echo e($deltas['present']); ?> <?php echo e(__('مقارنة بالأمس')); ?>

          </div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon amber"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-timer"></use></svg></div>
        <div>
          <div class="stat-label"><?php echo e(__('المتأخرون')); ?></div>
          <div class="stat-value"><?php echo e($stats['late']); ?></div>
          <div class="stat-trend <?php echo e($deltas['late'] <= 0 ? 'up' : 'down'); ?>">
            <?php echo e($deltas['late'] >= 0 ? '+' : ''); ?><?php echo e($deltas['late']); ?> <?php echo e(__('عن الأمس')); ?>

          </div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon red"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-x-circle"></use></svg></div>
        <div>
          <div class="stat-label"><?php echo e(__('الغائبون')); ?></div>
          <div class="stat-value"><?php echo e($stats['absent']); ?></div>
          <div class="stat-trend" style="color:var(--ink-400)"><?php echo e($attendanceRate); ?><?php echo e(__('% نسبة الحضور')); ?></div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon blue"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-calendar-check"></use></svg></div>
        <div>
          <div class="stat-label"><?php echo e(__('في إجازة معتمدة')); ?></div>
          <div class="stat-value"><?php echo e($stats['on_leave']); ?></div>
          <div class="stat-trend" style="color:var(--ink-400)">
            <?php echo e($stats['total'] > 0 ? round($stats['on_leave'] / $stats['total'] * 100, 1) : 0); ?><?php echo e(__('% من الموظفين')); ?>

          </div>
        </div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="stat-icon"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-clock"></use></svg></div>
        <div>
          <div class="stat-label"><?php echo e(__('ساعات العمل اليوم')); ?></div>
          <div class="stat-value"><?php echo e(number_format($stats['worked_hours'], 1)); ?><small><?php echo e(__('س')); ?></small></div>
          <div class="stat-trend <?php echo e($deltas['worked'] >= 0 ? 'up' : 'down'); ?>">
            <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-trending-up"></use></svg>
            <?php echo e($deltas['worked'] >= 0 ? '+' : ''); ?><?php echo e($deltas['worked']); ?> <?php echo e(__('س عن الأمس')); ?>

          </div>
        </div>
      </div>
    </div>
  </div>

  <?php echo $__env->make('admin.partials.charts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

  <div class="split mb-16">
    <div class="card">
      <div class="card-head">
        <div>
          <div class="card-title"><?php echo e(__('حضور اليوم')); ?></div>
          <div class="card-sub"><?php echo e(__('أحدث عمليات تسجيل الحضور والانصراف')); ?></div>
        </div>
        <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.attendance.index')); ?>"><?php echo e(__('عرض الكل')); ?></a>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th><?php echo e(__('الموظف')); ?></th>
              <th><?php echo e(__('الموقع')); ?></th>
              <th><?php echo e(__('الحضور')); ?></th>
              <th><?php echo e(__('الانصراف')); ?></th>
              <th><?php echo e(__('الحالة')); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td>
                  <div class="person">
                    <span class="avatar"><?php echo e(mb_substr($record->employee?->full_name_ar ?? __('م'), 0, 1)); ?></span>
                    <div>
                      <div class="p-name"><?php echo e($record->employee?->full_name_ar); ?></div>
                      <div class="p-meta mono"><?php echo e($record->employee?->employee_number); ?></div>
                    </div>
                  </div>
                </td>
                <td class="small"><?php echo e($record->workLocation?->name_ar); ?></td>
                <td class="num"><?php echo e($record->check_in_at?->format('H:i') ?? '—'); ?></td>
                <td class="num"><?php echo e($record->check_out_at?->format('H:i') ?? '—'); ?></td>
                <td>
                  <span class="badge <?php echo e(['present' => 'b-success', 'late' => 'b-warning', 'absent' => 'b-danger', 'leave' => 'b-info'][$record->status->value] ?? 'b-neutral'); ?>">
                    <?php echo e($record->status->getLabel()); ?>

                  </span>
                </td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr><td colspan="5" class="muted" style="text-align:center;padding:26px"><?php echo e(__('لا توجد سجلات حضور اليوم بعد.')); ?></td></tr>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <div class="card-title"><?php echo e(__('طلبات إجازة بانتظار الاعتماد')); ?></div>
          <div class="card-sub"><?php echo e($pendingRequests->count()); ?> <?php echo e(__('طلبات تحتاج قراراً')); ?></div>
        </div>
        <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.leave-requests.index', ['status' => 'pending'])); ?>"><?php echo e(__('عرض الكل')); ?></a>
      </div>
      <div class="card-body">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $pendingRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $leave): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <div class="row between" style="padding:10px 0;border-bottom:1px solid var(--ink-100)">
            <div class="person">
              <span class="avatar amber"><?php echo e(mb_substr($leave->employee?->full_name_ar ?? __('م'), 0, 1)); ?></span>
              <div>
                <div class="p-name"><?php echo e($leave->employee?->full_name_ar); ?></div>
                <div class="p-meta"><?php echo e($leave->leaveType?->name_ar); ?> · <?php echo e($leave->start_date?->format('d/m')); ?> — <?php echo e($leave->end_date?->format('d/m')); ?></div>
              </div>
            </div>
            <div class="row" style="gap:6px;align-items:center">
              <span class="badge b-warning"><?php echo e(rtrim(rtrim(number_format((float) $leave->days, 2, '.', ''), '0'), '.')); ?> <?php echo e(__('يوم')); ?></span>
              <form method="POST" action="<?php echo e(route('admin.leave-requests.approve', $leave)); ?>">
                <?php echo csrf_field(); ?>
                <button class="btn btn-success btn-icon" type="submit" title="<?php echo e(__('اعتماد')); ?>">
                  <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-check"></use></svg>
                </button>
              </form>
              <form method="POST" action="<?php echo e(route('admin.leave-requests.reject', $leave)); ?>">
                <?php echo csrf_field(); ?>
                <button class="btn btn-outline btn-icon" type="submit" title="<?php echo e(__('رفض')); ?>" style="color:var(--danger-600)">
                  <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-x"></use></svg>
                </button>
              </form>
            </div>
          </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <div class="empty"><?php echo e(__('لا توجد طلبات معلّقة.')); ?></div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="grid g2">
    <?php echo $__env->make('admin.partials.locations-map-live', ['locations' => $locations, 'mapHeight' => 330, 'showManageLink' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card">
      <div class="card-head">
        <div class="card-title"><?php echo e(__('أرصدة الإجازات (ساعات)')); ?></div>
        <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.leave-balances.index')); ?>"><?php echo e(__('إدارة الأرصدة')); ?></a>
      </div>
      <div class="card-body">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $balances; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $balance): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <div class="kpi-row">
            <span><?php echo e($balance['name']); ?></span>
            <span class="num"><b><?php echo e($balance['balance']); ?></b> <span class="muted small"><?php echo e(__('/ مستخدم')); ?> <?php echo e($balance['used']); ?></span></span>
          </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
      <div class="card-head" style="border-top:1px solid var(--line);border-bottom:0">
        <div class="card-title" style="font-size:13px"><?php echo e(__('العطلات القادمة')); ?></div>
      </div>
      <div class="card-body tight">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $upcomingHolidays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $holiday): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <div class="row between" style="padding:8px 0">
            <span><?php echo e($holiday->name_ar); ?></span>
            <span class="num muted small"><?php echo e($holiday->start_date?->format('d/m/Y')); ?></span>
          </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <div class="empty"><?php echo e(__('لا توجد عطلات قادمة.')); ?></div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/dashboard.blade.php ENDPATH**/ ?>