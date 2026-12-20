<?php $__env->startSection('title', __('طلبات الإجازات')); ?>
<?php $__env->startSection('crumb', __('طلبات الإجازات')); ?>
<?php $__env->startSection('page', 'leave-requests'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('طلبات الإجازات')); ?></h1>
      <p class="page-desc"><?php echo e($counts['pending']); ?> <?php echo e(__('بانتظار الاعتماد ·')); ?> <?php echo e($counts['approved']); ?> <?php echo e(__('معتمد ·')); ?> <?php echo e($counts['rejected']); ?> <?php echo e(__('مرفوض')); ?></p>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:16px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="width:170px">
          <label><?php echo e(__('الحالة')); ?></label>
          <select class="select" name="status">
            <option value=""><?php echo e(__('كل الحالات')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($status->value); ?>" <?php if(request('status') === $status->value): echo 'selected'; endif; ?>><?php echo e($status->getLabel()); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field" style="width:190px">
          <label><?php echo e(__('نوع الإجازة')); ?></label>
          <select class="select" name="type">
            <option value=""><?php echo e(__('كل الأنواع')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($type->id); ?>" <?php if(request('type') == $type->id): echo 'selected'; endif; ?>><?php echo e($type->name_ar); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field" style="flex:1;min-width:200px">
          <label><?php echo e(__('بحث')); ?></label>
          <div class="input-group">
            <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-search"></use></svg>
            <input class="input" name="q" placeholder="<?php echo e(__('اسم الموظف أو الرقم الوظيفي…')); ?>" value="<?php echo e(request('q')); ?>">
          </div>
        </div>
        <button class="btn btn-primary" type="submit"><?php echo e(__('تصفية')); ?></button>
        <a class="btn btn-ghost" href="<?php echo e(route('admin.leave-requests.index')); ?>"><?php echo e(__('مسح')); ?></a>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th><?php echo e(__('الموظف')); ?></th>
            <th><?php echo e(__('نوع الإجازة')); ?></th>
            <th><?php echo e(__('من')); ?></th>
            <th><?php echo e(__('إلى')); ?></th>
            <th><?php echo e(__('المدة')); ?></th>
            <th><?php echo e(__('السبب')); ?></th>
            <th><?php echo e(__('الحالة')); ?></th>
            <th><?php echo e(__('اعتماد')); ?></th>
            <th><?php echo e(__('إجراءات')); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $requests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $leave): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar"><?php echo e(mb_substr($leave->employee?->full_name_ar ?? __('م'), 0, 1)); ?></span>
                  <div>
                    <div class="p-name"><a href="<?php echo e(route('admin.leave-requests.show', $leave)); ?>"><?php echo e($leave->employee?->full_name_ar); ?></a></div>
                    <div class="p-meta mono"><?php echo e($leave->employee?->employee_number); ?></div>
                  </div>
                </div>
              </td>
              <td class="small"><?php echo e($leave->leaveType?->name_ar); ?></td>
              <td class="num"><?php echo e($leave->start_date?->format('Y-m-d')); ?></td>
              <td class="num"><?php echo e($leave->end_date?->format('Y-m-d')); ?></td>
              <td class="num"><?php echo e(rtrim(rtrim(number_format((float) $leave->days, 2), '0'), '.')); ?> <?php echo e(__('يوم')); ?></td>
              <td class="small" style="max-width:220px"><?php echo e(\Illuminate\Support\Str::limit($leave->reason, 60)); ?></td>
              <td>
                <span class="badge <?php echo e(['pending' => 'b-warning', 'approved' => 'b-success', 'rejected' => 'b-danger', 'cancelled' => 'b-neutral'][$leave->status->value] ?? 'b-neutral'); ?>">
                  <?php echo e($leave->status->getLabel()); ?>

                </span>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($leave->decision_notes): ?>
                  <div class="sub" style="max-width:200px" title="<?php echo e($leave->decision_notes); ?>"><?php echo e(\Illuminate\Support\Str::limit($leave->decision_notes, 45)); ?></div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </td>
              <td class="small"><?php echo e($leave->decidedBy?->name ?? '—'); ?></td>
              <td>
                <div class="table-actions">
                  <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.leave-requests.show', $leave)); ?>"><?php echo e(__('عرض')); ?></a>
                  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($leave->status->value === 'pending'): ?>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-requests.approve')): ?>
                      <form class="inline-form" method="POST" action="<?php echo e(route('admin.leave-requests.approve', $leave)); ?>" data-confirm="<?php echo e(__('اعتماد طلب إجازة')); ?> <?php echo e($leave->employee?->full_name_ar); ?> <?php echo e(__('وخصم')); ?> <?php echo e(rtrim(rtrim(number_format((float) $leave->days, 2), '0'), '.')); ?> <?php echo e(__('يوم من الرصيد؟')); ?>">
                        <?php echo csrf_field(); ?>
                        <button class="btn btn-primary btn-sm" type="submit"><?php echo e(__('اعتماد')); ?></button>
                      </form>
                      <a class="btn btn-danger btn-sm" href="<?php echo e(route('admin.leave-requests.reject.form', $leave)); ?>"><?php echo e(__('رفض')); ?></a>
                    <?php endif; ?>
                  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                  <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('leave-requests.delete')): ?>
                    <?php echo $__env->make('admin.partials.delete-form', [
                      'action' => route('admin.leave-requests.destroy', $leave),
                      'confirm' => __('حذف طلب إجازة للموظف').' '.$leave->employee?->full_name_ar.'؟',
                    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="9" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد طلبات مطابقة.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php echo $__env->make('admin.partials.pagination', ['paginator' => $requests], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/leave-requests/index.blade.php ENDPATH**/ ?>