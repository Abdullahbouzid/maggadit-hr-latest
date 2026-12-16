<?php $__env->startSection('title', __('طلب إجازة')); ?>
<?php $__env->startSection('crumb', __('طلبات الإجازات / عرض')); ?>
<?php $__env->startSection('page', 'leave-requests'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('طلب إجازة:')); ?> <?php echo e($leave->employee?->full_name_ar); ?></h1>
      <p class="page-desc mono"><?php echo e($leave->employee?->employee_number); ?> · <?php echo e($leave->leaveType?->name_ar); ?> · <?php echo e($leave->start_date?->format('Y-m-d')); ?> — <?php echo e($leave->end_date?->format('Y-m-d')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.employees.show', $leave->employee)); ?>"><?php echo e(__('ملف الموظف')); ?></a>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($leave->status->value === 'pending'): ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-requests.approve')): ?>
          <a class="btn btn-outline" href="<?php echo e(route('admin.leave-requests.reject.form', $leave)); ?>"><?php echo e(__('رفض الطلب')); ?></a>
          <form class="inline-form" method="POST" action="<?php echo e(route('admin.leave-requests.approve', $leave)); ?>">
            <?php echo csrf_field(); ?>
            <button class="btn btn-success" type="submit"><?php echo e(__('اعتماد الطلب')); ?></button>
          </form>
        <?php endif; ?>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-requests.delete')): ?>
        <?php echo $__env->make('admin.partials.delete-form', [
          'action' => route('admin.leave-requests.destroy', $leave),
          'confirm' => __('حذف طلب الإجازة').' '.$leave->id.'؟',
          'buttonClass' => 'btn btn-outline is-danger',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.leave-requests.index')); ?>"><?php echo e(__('رجوع')); ?></a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('المدة')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e(rtrim(rtrim(number_format((float) $leave->days, 2), '0'), '.')); ?> <small><?php echo e(__('يوم')); ?></small></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الساعات')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e(rtrim(rtrim(number_format((float) $leave->hours, 2), '0'), '.')); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الحالة')); ?></div><div class="stat-value" style="font-size:15px;margin-top:6px"><?php echo e($leave->status->getLabel()); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('تاريخ التقديم')); ?></div><div class="stat-value mono" style="font-size:15px;margin-top:6px"><?php echo e($leave->submitted_at?->format('Y-m-d H:i') ?? '—'); ?></div></div></div></div>
  </div>

  <div class="split-even">
    <div class="card">
      <div class="card-head"><div class="card-title"><?php echo e(__('بيانات الطلب')); ?></div></div>
      <div class="card-body">
        <div class="form-grid two">
          <div><div class="stat-label"><?php echo e(__('نوع الإجازة')); ?></div><div><?php echo e($leave->leaveType?->name_ar); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('الوحدة')); ?></div><div><?php echo e($leave->unit?->getLabel() ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('من')); ?></div><div class="mono"><?php echo e($leave->start_date?->format('Y-m-d')); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('إلى')); ?></div><div class="mono"><?php echo e($leave->end_date?->format('Y-m-d')); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('القسم')); ?></div><div><?php echo e($leave->employee?->department?->name_ar ?? '—'); ?></div></div>
          <div><div class="stat-label"><?php echo e(__('موقع العمل')); ?></div><div><?php echo e($leave->employee?->workLocation?->name_ar ?? '—'); ?></div></div>
          <div style="grid-column:1/-1"><div class="stat-label"><?php echo e(__('سبب الإجازة')); ?></div><div><?php echo e($leave->reason ?? '—'); ?></div></div>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($leave->attachment_path): ?>
            <div style="grid-column:1/-1"><div class="stat-label"><?php echo e(__('المرفق')); ?></div><a href="<?php echo e(asset('storage/'.$leave->attachment_path)); ?>" target="_blank"><?php echo e(__('عرض المرفق')); ?></a></div>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($leave->decision_notes): ?>
            <div style="grid-column:1/-1"><div class="stat-label"><?php echo e(__('ملاحظات القرار')); ?></div><div><?php echo e($leave->decision_notes); ?></div></div>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div class="card-title"><?php echo e(__('مسار الموافقات')); ?></div></div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th><?php echo e(__('المستوى')); ?></th><th><?php echo e(__('المعتمِد')); ?></th><th><?php echo e(__('الحالة')); ?></th><th><?php echo e(__('ملاحظات')); ?></th><th><?php echo e(__('التاريخ')); ?></th></tr></thead>
          <tbody>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $leave->approvals->sortBy('level'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $approval): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td class="num"><?php echo e($approval->level); ?></td>
                <td class="small"><?php echo e($approval->approver?->name ?? '—'); ?></td>
                <td class="small"><?php echo e($approval->status); ?></td>
                <td class="small"><?php echo e($approval->notes ?? '—'); ?></td>
                <td class="num small"><?php echo e($approval->acted_at?->format('Y-m-d H:i') ?? '—'); ?></td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr><td colspan="5" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا توجد موافقات مسجّلة.')); ?></td></tr>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($leave->decidedBy): ?>
        <div class="card-body small muted"><?php echo e(__('القرار النهائي بواسطة')); ?> <?php echo e($leave->decidedBy->name); ?> <?php echo e(__('في')); ?> <?php echo e($leave->decided_at?->format('Y-m-d H:i')); ?></div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/leave-requests/show.blade.php ENDPATH**/ ?>