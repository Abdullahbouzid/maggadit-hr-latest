<?php $__env->startSection('title', __('مركز التقارير')); ?>
<?php $__env->startSection('crumb', __('مركز التقارير')); ?>
<?php $__env->startSection('page', 'reports'); ?>

<?php
  $exportQuery = collect(request()->only([
    'from', 'to', 'employee', 'q', 'department', 'location', 'status', 'schedule', 'registration',
  ]))->merge([
    'late_only' => request()->boolean('late_only') ? 1 : null,
    'overtime_only' => request()->boolean('overtime_only') ? 1 : null,
    'missing_checkout' => request()->boolean('missing_checkout') ? 1 : null,
  ])->filter(fn ($v) => $v !== null && $v !== '')->all();
?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('مركز التقارير')); ?></h1>
      <p class="page-desc"><?php echo e($from); ?> — <?php echo e($to); ?> · <?php echo e($summary['records']); ?> <?php echo e(__('سجل حضور')); ?> · <?php echo e($summary['employees']); ?> <?php echo e(__('موظف')); ?></p>
    </div>
    <div class="page-actions">
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('reports.export')): ?>
        <a class="btn btn-outline" href="<?php echo e(route('admin.reports.export', $exportQuery + ['format' => 'xlsx'])); ?>">
          <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-download"></use></svg> <?php echo e(__('Excel')); ?>

        </a>
        <a class="btn btn-outline" href="<?php echo e(route('admin.reports.export', $exportQuery + ['format' => 'pdf'])); ?>">
          <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-file-text"></use></svg> <?php echo e(__('PDF')); ?>

        </a>
        <a class="btn btn-ghost" href="<?php echo e(route('admin.reports.export', $exportQuery + ['format' => 'csv'])); ?>"><?php echo e(__('CSV')); ?></a>
      <?php endif; ?>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div>
        <div class="card-title"><?php echo e(__('فلاتر التقرير')); ?></div>
        <div class="card-sub"><?php echo e(__('تُطبَّق الفلاتر نفسها على العرض وعلى ملفات Excel و PDF.')); ?></div>
      </div>
    </div>
    <div class="card-body">
      <form method="GET" class="form-grid three" style="gap:12px">
        <div class="field"><label><?php echo e(__('من تاريخ')); ?></label><input class="input mono" type="date" name="from" value="<?php echo e($from); ?>"></div>
        <div class="field"><label><?php echo e(__('إلى تاريخ')); ?></label><input class="input mono" type="date" name="to" value="<?php echo e($to); ?>"></div>
        <div class="field">
          <label><?php echo e(__('الموظف')); ?></label>
          <select class="select" name="employee">
            <option value=""><?php echo e(__('كل الموظفين')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($employee->id); ?>" <?php if((int) request('employee') === $employee->id): echo 'selected'; endif; ?>><?php echo e($employee->employee_number); ?> — <?php echo e($employee->full_name_ar); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field"><label><?php echo e(__('الرقم الوظيفي أو الاسم')); ?></label><input class="input" name="q" value="<?php echo e(request('q')); ?>" placeholder="<?php echo e(__('بحث حر…')); ?>"></div>
        <div class="field">
          <label><?php echo e(__('القسم')); ?></label>
          <select class="select" name="department">
            <option value=""><?php echo e(__('كل الأقسام')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $department): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($department->id); ?>" <?php if((int) request('department') === $department->id): echo 'selected'; endif; ?>><?php echo e($department->name_ar); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field">
          <label><?php echo e(__('موقع العمل')); ?></label>
          <select class="select" name="location">
            <option value=""><?php echo e(__('كل المواقع')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($location->id); ?>" <?php if((int) request('location') === $location->id): echo 'selected'; endif; ?>><?php echo e($location->name_ar); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field">
          <label><?php echo e(__('جدول الدوام')); ?></label>
          <select class="select" name="schedule">
            <option value=""><?php echo e(__('كل الجداول')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $schedules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $schedule): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($schedule->id); ?>" <?php if((int) request('schedule') === $schedule->id): echo 'selected'; endif; ?>><?php echo e($schedule->name); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field">
          <label><?php echo e(__('حالة الحضور')); ?></label>
          <select class="select" name="status">
            <option value=""><?php echo e(__('كل الحالات')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($status->value); ?>" <?php if(request('status') === $status->value): echo 'selected'; endif; ?>><?php echo e($status->getLabel()); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field">
          <label><?php echo e(__('طريقة التسجيل')); ?></label>
          <select class="select" name="registration">
            <option value=""><?php echo e(__('الكل')); ?></option>
            <option value="auto" <?php if(request('registration') === 'auto'): echo 'selected'; endif; ?>><?php echo e(__('تسجيل آلي (GPS)')); ?></option>
            <option value="manual" <?php if(request('registration') === 'manual'): echo 'selected'; endif; ?>><?php echo e(__('تسجيل يدوي')); ?></option>
          </select>
        </div>
      </form>
      <form method="GET" class="row wrap mt-8" style="gap:16px;align-items:center">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = request()->only(['from', 'to', 'employee', 'q', 'department', 'location', 'status', 'schedule', 'registration']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($value !== null && $value !== ''): ?><input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>"><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="late_only" value="1" <?php if(request()->boolean('late_only')): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('المتأخرون فقط')); ?></label>
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="overtime_only" value="1" <?php if(request()->boolean('overtime_only')): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('العمل الإضافي فقط')); ?></label>
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="missing_checkout" value="1" <?php if(request()->boolean('missing_checkout')): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('لم يسجلوا انصرافاً')); ?></label>
        <button class="btn btn-primary btn-sm" type="submit"><?php echo e(__('تطبيق الفلاتر')); ?></button>
        <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.reports.index')); ?>"><?php echo e(__('إعادة تعيين')); ?></a>
      </form>
    </div>
  </div>

  <div class="grid g5 mb-16">
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('السجلات')); ?></div><div class="stat-value"><?php echo e($summary['records']); ?></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('ساعات العمل')); ?></div><div class="stat-value"><?php echo e($summary['worked_hours']); ?></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('دقائق التأخير')); ?></div><div class="stat-value"><?php echo e($summary['late_minutes']); ?></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('دقائق إضافي')); ?></div><div class="stat-value"><?php echo e($summary['overtime_minutes']); ?></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('بدون انصراف')); ?></div><div class="stat-value"><?php echo e($summary['missing_checkout']); ?></div></div></div></div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div>
        <div class="card-title"><?php echo e(__('تفصيل سجلات الحضور')); ?></div>
        <div class="card-sub"><?php echo e(__('أول')); ?> <?php echo e(min($records->count(), 200)); ?> <?php echo e(__('سجل من أصل')); ?> <?php echo e($records->count()); ?> <?php echo e(__('— التصدير يشمل كل النتائج')); ?></div>
      </div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th><?php echo e(__('الموظف')); ?></th>
            <th><?php echo e(__('الموقع')); ?></th>
            <th><?php echo e(__('التاريخ')); ?></th>
            <th><?php echo e(__('الحضور')); ?></th>
            <th><?php echo e(__('الانصراف')); ?></th>
            <th><?php echo e(__('ساعات')); ?></th>
            <th><?php echo e(__('تأخير')); ?></th>
            <th><?php echo e(__('مبرَّر')); ?></th>
            <th><?php echo e(__('إضافي')); ?></th>
            <th><?php echo e(__('الحالة')); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $records->take(200); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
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
              <td class="small"><?php echo e($record->workLocation?->name_ar ?? '—'); ?></td>
              <td class="num small"><?php echo e($record->work_date?->format('Y-m-d')); ?></td>
              <td class="num small"><?php echo e($record->check_in_at?->format('H:i') ?? '—'); ?></td>
              <td class="num small"><?php echo e($record->check_out_at?->format('H:i') ?? '—'); ?></td>
              <td class="num"><?php echo e(round(((int) $record->worked_minutes) / 60, 1)); ?></td>
              <td class="num"><?php echo e((int) $record->late_minutes); ?></td>
              <td class="num"><?php echo e((int) $record->justified_minutes); ?></td>
              <td class="num"><?php echo e((int) $record->overtime_minutes); ?></td>
              <td>
                <span class="badge <?php echo e(['present' => 'b-success', 'late' => 'b-warning', 'absent' => 'b-danger', 'leave' => 'b-info', 'holiday' => 'b-neutral'][$record->status->value] ?? 'b-neutral'); ?>">
                  <?php echo e($record->status->getLabel()); ?>

                </span>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="10" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد بيانات مطابقة للفلاتر.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title"><?php echo e(__('ملخص الحضور حسب الموظف')); ?></div>
        <div class="card-sub"><?php echo e(__('مرتب حسب ساعات العمل الفعلية')); ?></div>
      </div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('القسم')); ?></th><th><?php echo e(__('أيام مسجّلة')); ?></th><th><?php echo e(__('ساعات العمل')); ?></th><th><?php echo e(__('تأخير (د)')); ?></th><th><?php echo e(__('إضافي (د)')); ?></th><th><?php echo e(__('غياب')); ?></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $byEmployee; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar"><?php echo e(mb_substr($row['employee']?->full_name_ar ?? __('م'), 0, 1)); ?></span>
                  <div>
                    <div class="p-name"><?php echo e($row['employee']?->full_name_ar); ?></div>
                    <div class="p-meta mono"><?php echo e($row['employee']?->employee_number); ?></div>
                  </div>
                </div>
              </td>
              <td class="small"><?php echo e($row['employee']?->department?->name_ar ?? '—'); ?></td>
              <td class="num"><?php echo e($row['days']); ?></td>
              <td class="num"><b><?php echo e($row['worked']); ?></b></td>
              <td class="num"><?php echo e($row['late']); ?></td>
              <td class="num"><?php echo e($row['overtime']); ?></td>
              <td class="num"><?php echo e($row['absent']); ?></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="7" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد بيانات في هذه الفترة.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/reports/index.blade.php ENDPATH**/ ?>