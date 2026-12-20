<?php $__env->startSection('title', __('إسناد الموظفين للدوام')); ?>
<?php $__env->startSection('crumb', __('جداول وأنواع الدوام')); ?>
<?php $__env->startSection('page', 'schedules'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('إسناد الموظفين لجداول الدوام')); ?></h1>
      <p class="page-desc"><?php echo e(__('اختر الجدول والموظفين وتاريخ السريان — يُحفظ سجل الإسناد السابق تلقائياً.')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.schedules.index')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-arrow-right"></use></svg> <?php echo e(__('العودة للجداول')); ?>

      </a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div class="card-title"><?php echo e(__('إسناد جديد')); ?></div>
      <div class="right"><span class="badge b-neutral no-dot"><?php echo e($employees->count()); ?> <?php echo e(__('موظف')); ?></span></div>
    </div>
    <div class="card-body">
      <form method="POST" action="<?php echo e(route('admin.schedules.assign.store')); ?>">
        <?php echo csrf_field(); ?>
        <div class="form-grid three">
          <div class="field">
            <label><?php echo e(__('جدول الدوام')); ?></label>
            <select class="select" name="work_schedule_id" required>
              <option value=""><?php echo e(__('اختر الجدول')); ?></option>
              <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $schedules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $schedule): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($schedule->id); ?>" <?php if((int) old('work_schedule_id', request('schedule')) === $schedule->id): echo 'selected'; endif; ?>>
                  <?php echo e($schedule->name); ?> — <?php echo e($schedule->weeklySummary()); ?>

                </option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </select>
          </div>
          <div class="field">
            <label><?php echo e(__('ساري من تاريخ')); ?></label>
            <input class="input mono" type="date" name="effective_from" value="<?php echo e(old('effective_from', now()->toDateString())); ?>" required>
          </div>
          <div class="field">
            <label><?php echo e(__('سبب الإسناد (اختياري)')); ?></label>
            <input class="input" name="reason" value="<?php echo e(old('reason')); ?>" placeholder="<?php echo e(__('نقل إلى الوردية المسائية')); ?>">
          </div>
        </div>

        <div class="row between mt-16" style="align-items:center">
          <div class="card-title" style="font-size:13px"><?php echo e(__('الموظفون')); ?></div>
          <label class="small" style="display:flex;gap:6px;align-items:center">
            <input type="checkbox" id="select-all" style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('تحديد الكل')); ?>

          </label>
        </div>

        <div class="table-wrap mt-8">
          <table class="tbl">
            <thead>
              <tr><th style="width:38px"></th><th><?php echo e(__('الرقم الوظيفي')); ?></th><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('القسم')); ?></th><th><?php echo e(__('الجدول الحالي')); ?></th><th><?php echo e(__('الدوام الحالي')); ?></th></tr>
            </thead>
            <tbody>
              <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                  <td><input type="checkbox" class="emp-check" name="employee_ids[]" value="<?php echo e($employee->id); ?>" <?php if(in_array($employee->id, old('employee_ids', []))): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"></td>
                  <td class="mono small"><?php echo e($employee->employee_number); ?></td>
                  <td>
                    <b><?php echo e($employee->full_name_ar); ?></b>
                    <div class="sub"><?php echo e($employee->jobPosition?->title_ar ?? '—'); ?></div>
                  </td>
                  <td class="small muted"><?php echo e($employee->department?->name_ar ?? '—'); ?></td>
                  <td class="small"><?php echo e($employee->workSchedule?->name ?? __('بدون جدول')); ?></td>
                  <td class="small mono">
                    <?php echo e($employee->start_time ? substr((string) $employee->start_time, 0, 5) : '—'); ?>

                    <span class="muted">→</span>
                    <?php echo e($employee->end_time ? substr((string) $employee->end_time, 0, 5) : '—'); ?>

                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="row mt-16">
          <button class="btn btn-primary" type="submit"><?php echo e(__('إسناد الموظفين المحددين')); ?></button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div class="card-title"><?php echo e(__('سجل الإسنادات')); ?></div>
      <div class="right"><span class="badge b-neutral no-dot"><?php echo e(__('آخر')); ?> <?php echo e($history->count()); ?></span></div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('الجدول')); ?></th><th><?php echo e(__('من')); ?></th><th><?php echo e(__('إلى')); ?></th><th><?php echo e(__('السبب')); ?></th><th><?php echo e(__('بواسطة')); ?></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <b><?php echo e($row->employee?->full_name_ar ?? '—'); ?></b>
                <div class="sub mono"><?php echo e($row->employee?->employee_number); ?></div>
              </td>
              <td class="small"><?php echo e($row->schedule?->name ?? '—'); ?></td>
              <td class="num small"><?php echo e($row->effective_from?->format('Y-m-d')); ?></td>
              <td class="num small"><?php echo e($row->effective_to?->format('Y-m-d') ?? __('مفتوح')); ?></td>
              <td class="small muted"><?php echo e($row->reason ?: '—'); ?></td>
              <td class="small muted"><?php echo e($row->assignedBy?->name ?? __('النظام')); ?></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="6" class="muted" style="text-align:center;padding:26px"><?php echo e(__('لا يوجد سجل إسنادات بعد.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    document.getElementById('select-all')?.addEventListener('change', function (event) {
      document.querySelectorAll('.emp-check').forEach(function (checkbox) {
        checkbox.checked = event.target.checked;
      });
    });
  </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/schedules/assign.blade.php ENDPATH**/ ?>