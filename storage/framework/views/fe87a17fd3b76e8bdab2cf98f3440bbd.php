<?php $__env->startSection('title', __('ملف الموظف')); ?>
<?php $__env->startSection('crumb', __('الموظفون / عرض')); ?>
<?php $__env->startSection('page', 'employees'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e($employee->full_name_ar); ?></h1>
      <p class="page-desc mono"><?php echo e($employee->employee_number); ?> · <?php echo e($employee->jobPosition?->title_ar ?? __('بدون مسمى')); ?> · <?php echo e($employee->department?->name_ar ?? __('بدون قسم')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.attendance.index', ['q' => $employee->employee_number])); ?>"><?php echo e(__('سجلات الحضور')); ?></a>
      <a class="btn btn-outline" href="<?php echo e(route('admin.leave-balances.show', $employee)); ?>"><?php echo e(__('رصيد الإجازات')); ?></a>
      <a class="btn btn-primary" href="<?php echo e(route('admin.employees.edit', $employee)); ?>"><?php echo e(__('تعديل البيانات')); ?></a>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('employees.delete')): ?>
        <?php echo $__env->make('admin.partials.delete-form', [
          'action' => route('admin.employees.destroy', $employee),
          'confirm' => __('حذف الموظف').' '.$employee->full_name_ar.'؟',
          'buttonClass' => 'btn btn-outline is-danger',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.employees.index')); ?>"><?php echo e(__('رجوع')); ?></a>
    </div>
  </div>

  <div class="split-even">
    <div class="card">
      <div class="card-head"><div class="card-title"><?php echo e(__('البيانات الوظيفية')); ?></div>
        <span class="badge <?php echo e(['active' => 'b-success', 'suspended' => 'b-warning', 'resigned' => 'b-neutral', 'terminated' => 'b-danger'][$employee->status->value] ?? 'b-neutral'); ?>"><?php echo e($employee->status->getLabel()); ?></span>
      </div>
      <div class="card-body">
        <div class="form-grid two">
          <div><div class="stat-label"><?php echo e(__('موقع العمل')); ?></div><div><?php echo e($employee->workLocation?->name_ar ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('جدول الدوام')); ?></div><div><?php echo e($employee->workSchedule?->name ?? __('الافتراضي')); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('المدير المباشر')); ?></div><div><?php echo e($employee->manager?->full_name_ar ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('نوع الدوام')); ?></div><div><?php echo e($employee->employment_type?->getLabel() ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('ساعات العمل اليومية')); ?></div><div class="mono"><?php echo e($employee->daily_hours); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('أوقات الدوام')); ?></div><div class="mono"><?php echo e(substr((string) $employee->start_time, 0, 5)); ?> — <?php echo e(substr((string) $employee->end_time, 0, 5)); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('فترة السماح')); ?></div><div class="mono"><?php echo e($employee->grace_minutes); ?> <?php echo e(__('دقيقة')); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('تاريخ التوظيف')); ?></div><div class="mono"><?php echo e($employee->hire_date?->format('Y-m-d') ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('الهاتف')); ?></div><div class="mono"><?php echo e($employee->phone ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('البريد الإلكتروني')); ?></div><div class="mono"><?php echo e($employee->email ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('الرقم الوطني')); ?></div><div class="mono"><?php echo e($employee->national_id ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('تاريخ انتهاء الخدمة')); ?></div><div class="mono"><?php echo e($employee->termination_date?->format('Y-m-d') ?? '—'); ?></div></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title"><?php echo e(__('أرصدة الإجازات')); ?></div>
        <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.leave-balances.show', $employee)); ?>"><?php echo e(__('كل الحركات')); ?></a>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th><?php echo e(__('النوع')); ?></th><th><?php echo e(__('السنة')); ?></th><th><?php echo e(__('الرصيد (يوم)')); ?></th><th><?php echo e(__('المستخدم (يوم)')); ?></th></tr></thead>
          <tbody>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $balances; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $balance): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td class="small"><?php echo e($balance->leaveType?->name_ar); ?></td>
                <td class="num"><?php echo e($balance->year); ?></td>
                <td class="num"><b><?php echo e(number_format($balance->balance_minutes / 60 / max(1, (float) $employee->daily_hours), 2)); ?></b></td>
                <td class="num"><?php echo e(number_format($balance->used_minutes / 60 / max(1, (float) $employee->daily_hours), 2)); ?></td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr><td colspan="4" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا توجد أرصدة مسجّلة.')); ?></td></tr>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card mt-16">
    <div class="card-head"><div class="card-title"><?php echo e(__('آخر 10 سجلات حضور')); ?></div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('التاريخ')); ?></th><th><?php echo e(__('الموقع')); ?></th><th><?php echo e(__('الحضور')); ?></th><th><?php echo e(__('الانصراف')); ?></th><th><?php echo e(__('ساعات العمل')); ?></th><th><?php echo e(__('تأخير (د)')); ?></th><th><?php echo e(__('مبرر (د)')); ?></th><th><?php echo e(__('إضافي (د)')); ?></th><th><?php echo e(__('الحالة')); ?></th><th></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td class="num"><?php echo e($record->work_date?->format('Y-m-d')); ?></td>
              <td class="small"><?php echo e($record->workLocation?->name_ar ?? '—'); ?></td>
              <td class="num"><?php echo e($record->check_in_at?->format('H:i') ?? '—'); ?></td>
              <td class="num"><?php echo e($record->check_out_at?->format('H:i') ?? '—'); ?></td>
              <td class="num"><?php echo e(number_format($record->worked_minutes / 60, 2)); ?></td>
              <td class="num"><?php echo e($record->late_minutes); ?></td>
              <td class="num"><?php echo e($record->justified_minutes); ?></td>
              <td class="num"><?php echo e($record->overtime_minutes); ?></td>
              <td class="small"><?php echo e($record->status->getLabel()); ?></td>
              <td><a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.attendance.show', $record)); ?>"><?php echo e(__('عرض')); ?></a></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="10" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا توجد سجلات حضور.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card mt-16">
    <div class="card-head"><div class="card-title"><?php echo e(__('سجل التنقلات بين المواقع')); ?></div>
      <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.transfers.create', ['employee' => $employee->id])); ?>"><?php echo e(__('تسجيل نقل')); ?></a>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('من موقع')); ?></th><th><?php echo e(__('إلى موقع')); ?></th><th><?php echo e(__('التاريخ')); ?></th><th><?php echo e(__('السبب')); ?></th><th></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $transfers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transfer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td class="small"><?php echo e($transfer->fromLocation?->name_ar ?? '—'); ?></td>
              <td class="small"><b><?php echo e($transfer->toLocation?->name_ar ?? '—'); ?></b></td>
              <td class="num"><?php echo e($transfer->transferred_at?->format('Y-m-d')); ?></td>
              <td class="small"><?php echo e($transfer->reason ?? '—'); ?></td>
              <td><a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.transfers.show', $transfer)); ?>"><?php echo e(__('عرض')); ?></a></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا توجد تنقلات.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/employees/show.blade.php ENDPATH**/ ?>