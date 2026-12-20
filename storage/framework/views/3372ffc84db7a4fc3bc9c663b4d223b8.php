<?php $__env->startSection('title', __('سجلات الحضور')); ?>
<?php $__env->startSection('crumb', __('سجلات الحضور')); ?>
<?php $__env->startSection('page', 'attendance'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('سجلات الحضور والانصراف')); ?></h1>
      <p class="page-desc"><?php echo e(now()->translatedFormat(__('l، j F Y'))); ?> · <?php echo e($records->total()); ?> <?php echo e(__('سجل')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.attendance.review')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-shield-check"></use></svg> <?php echo e(__('مراجعة المحاولات')); ?>

      </a>
      <form method="POST" action="<?php echo e(route('admin.attendance.mark-absences')); ?>" data-confirm="<?php echo e(__('تسجيل غياب لكل من لم يسجّل حضوراً اليوم؟')); ?>">
        <?php echo csrf_field(); ?>
        <button class="btn btn-outline" type="submit">
          <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-alert"></use></svg> <?php echo e(__('رصد غياب اليوم')); ?>

        </button>
      </form>
      <a class="btn btn-primary" href="<?php echo e(route('admin.attendance.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('تسجيل يدوي')); ?>

      </a>
    </div>
  </div>


  <div class="card mb-16">
    <div class="card-body" style="padding:16px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="width:160px"><label><?php echo e(__('من تاريخ')); ?></label><input class="input mono" type="date" name="from" value="<?php echo e(request('from')); ?>"></div>
        <div class="field" style="width:160px"><label><?php echo e(__('إلى تاريخ')); ?></label><input class="input mono" type="date" name="to" value="<?php echo e(request('to')); ?>"></div>
        <div class="field" style="width:180px">
          <label><?php echo e(__('الموقع')); ?></label>
          <select class="select" name="location">
            <option value=""><?php echo e(__('كل المواقع')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($location->id); ?>" <?php if(request('location') == $location->id): echo 'selected'; endif; ?>><?php echo e($location->name_ar); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field" style="width:170px">
          <label><?php echo e(__('القسم')); ?></label>
          <select class="select" name="department">
            <option value=""><?php echo e(__('كل الأقسام')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $department): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($department->id); ?>" <?php if(request('department') == $department->id): echo 'selected'; endif; ?>><?php echo e($department->name_ar); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field" style="width:160px">
          <label><?php echo e(__('الحالة')); ?></label>
          <select class="select" name="status">
            <option value=""><?php echo e(__('كل الحالات')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($status->value); ?>" <?php if(request('status') === $status->value): echo 'selected'; endif; ?>><?php echo e($status->getLabel()); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field" style="flex:1;min-width:190px">
          <label><?php echo e(__('بحث')); ?></label>
          <div class="input-group">
            <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-search"></use></svg>
            <input class="input" name="q" placeholder="<?php echo e(__('اسم الموظف أو الرقم الوظيفي…')); ?>" value="<?php echo e(request('q')); ?>">
          </div>
        </div>
        <button class="btn btn-primary" type="submit"><?php echo e(__('تطبيق الفلاتر')); ?></button>
        <a class="btn btn-ghost" href="<?php echo e(route('admin.attendance.index')); ?>"><?php echo e(__('مسح')); ?></a>
      </form>
    </div>
  </div>

  <div class="grid g3 mb-16">
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('ساعات العمل')); ?></div><div class="stat-value"><?php echo e($totals['worked']); ?> <small><?php echo e(__('س')); ?></small></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('دقائق التأخير')); ?></div><div class="stat-value"><?php echo e($totals['late']); ?></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('دقائق إضافي')); ?></div><div class="stat-value"><?php echo e($totals['overtime']); ?></div></div></div></div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th><?php echo e(__('الموظف')); ?></th>
            <th><?php echo e(__('الموقع')); ?></th>
            <th><?php echo e(__('التاريخ')); ?></th>
            <th><?php echo e(__('الحضور')); ?></th>
            <th><?php echo e(__('الانصراف')); ?></th>
            <th><?php echo e(__('ساعات العمل')); ?></th>
            <th><?php echo e(__('تأخير (د)')); ?></th>
            <th><?php echo e(__('مبرر (د)')); ?></th>
            <th><?php echo e(__('إضافي (د)')); ?></th>
            <th><?php echo e(__('الحالة')); ?></th>
            <th><?php echo e(__('التسجيل')); ?></th>
            <th></th>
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
                    <div class="p-meta mono"><?php echo e($record->employee?->employee_number); ?> · <?php echo e($record->employee?->department?->name_ar); ?></div>
                  </div>
                </div>
              </td>
              <td class="small"><?php echo e($record->workLocation?->name_ar); ?></td>
              <td class="num"><?php echo e($record->work_date?->format('Y-m-d')); ?></td>
              <td class="num"><?php echo e($record->check_in_at?->format('H:i') ?? '—'); ?></td>
              <td class="num"><?php echo e($record->check_out_at?->format('H:i') ?? '—'); ?></td>
              <td class="num"><?php echo e(number_format($record->worked_minutes / 60, 2)); ?></td>
              <td class="num">
                <?php echo e($record->late_minutes); ?>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if((int) $record->raw_late_minutes > (int) $record->late_minutes): ?>
                  <div class="sub"><?php echo e((int) $record->raw_late_minutes); ?> <?php echo e(__('قبل التبرير')); ?></div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </td>
              <td class="num"><?php echo e($record->justified_minutes); ?></td>
              <td class="num"><?php echo e($record->overtime_minutes); ?></td>
              <td>
                <span class="badge <?php echo e(['present' => 'b-success', 'late' => 'b-warning', 'absent' => 'b-danger', 'leave' => 'b-info', 'holiday' => 'b-neutral'][$record->status->value] ?? 'b-neutral'); ?>">
                  <?php echo e($record->status->getLabel()); ?>

                </span>
              </td>
              <td class="small"><?php echo e($record->is_manual ? __('يدوي') : __('آلي')); ?></td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.attendance.show', $record)); ?>"><?php echo e(__('عرض')); ?></a>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if((int) ($record->raw_late_minutes ?? $record->late_minutes) > 0): ?>
                  <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any(['attendance.update', 'attendance.approve'])): ?>
                    <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.attendance.justify.form', $record)); ?>"><?php echo e(__('تبرير')); ?></a>
                  <?php endif; ?>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('attendance.delete')): ?>
                  <?php echo $__env->make('admin.partials.delete-form', [
                    'action' => route('admin.attendance.destroy', $record),
                    'confirm' => __('حذف سجل حضور').' '.$record->employee?->full_name_ar.' — '.$record->work_date?->format('Y-m-d').'؟',
                  ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="12" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد سجلات مطابقة للفلاتر.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php echo $__env->make('admin.partials.pagination', ['paginator' => $records], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/attendance/index.blade.php ENDPATH**/ ?>